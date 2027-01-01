<?php
/**
 * Pitches and assignments for the app.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Assignments;

use Pressylo\Modules\Articles\ArticleFields;
use Pressylo\Modules\Articles\ArticleRecords;
use Pressylo\Modules\Articles\ArticleWriter;
use Pressylo\Modules\Taxonomy\DeskRepository;
use Pressylo\Modules\Taxonomy\Terms;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\Policy;
use Pressylo\Platform\Access\Surface;
use Pressylo\Platform\Accounts\StaffAccounts;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\RecordChange;
use WP_Term;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Finds, checks and describes them. What somebody may not see is "not found".
 */
final class Assignments {

	/**
	 * What is needed.
	 *
	 * @param AssignmentRepository $assignments All of them.
	 * @param Policy               $policy      Rights and limits.
	 * @param DeskRepository       $desks       All desks.
	 * @param ArticleWriter        $writer      Makes the draft.
	 * @param ArticleRecords       $records     Rows of articles.
	 */
	public function __construct(
		private readonly AssignmentRepository $assignments,
		private readonly Policy $policy,
		private readonly DeskRepository $desks,
		private readonly ArticleWriter $writer,
		private readonly ArticleRecords $records,
	) {
	}

	/**
	 * Schema of describe().
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		$text   = array( 'type' => 'string' );
		$number = array( 'type' => 'integer' );
		return array(
			'id'                  => $number,
			'version'             => $number,
			'title'               => $text,
			'brief'               => $text,
			'section_id'          => $number,
			'section_name'        => $text,
			'desk_id'             => $number,
			'assignee_id'         => $number,
			'assignee_name'       => $text,
			'photographer_id'     => $number,
			'photographer_name'   => $text,
			'photographer_answer' => $text,
			'article_id'          => $number,
			'status'              => $text,
			'due_at'              => array( 'type' => array( 'string', 'null' ) ),
			'length_words'        => $number,
			'place_name'          => $text,
			'attachments'         => InputFields::describe_list(
				array(
					'id'    => $number,
					'title' => $text,
					'url'   => $text,
				)
			),
			'decision_reason'     => $text,
			'created_by_name'     => $text,
			'created_at'          => $text,
			'allowed_actions'     => array(
				'type'  => 'array',
				'items' => $text,
			),
		);
	}

	/**
	 * Fields that can be sent. What is not sent stays as it is.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_input_fields(): array {
		$text = static fn( int $most ): array => array_diff_key( InputFields::text( $most ), array( 'default' => '' ) );
		$id   = array_diff_key( InputFields::id( 0 ), array( 'default' => 0 ) );
		return array(
			'title'           => InputFields::text( 300, 1 ),
			'brief'           => $text( 10000 ),
			'section_id'      => $id,
			'desk_id'         => $id,
			'assignee_id'     => $id,
			'photographer_id' => $id,
			'due_at'          => ArticleFields::moment(),
			'length_words'    => array(
				'type'    => 'integer',
				'minimum' => 0,
				'maximum' => 100000,
			),
			'place_name'      => $text( 200 ),
			'attachment_ids'  => array_diff_key( InputFields::ids( 20 ), array( 'default' => array() ) ),
		);
	}

	/**
	 * What the person sees.
	 *
	 * @param Actor $actor Who is asking.
	 */
	public function get_visible_scope( Actor $actor ): AccessScope {
		return AccessScope::limited_to( array( 'own' => array( $actor->user_id ) ) )->merge( $this->policy->get_scope( $actor, 'manage_assignments' ) );
	}

	/**
	 * One that the person sees.
	 *
	 * @param int                    $id       Its id.
	 * @param Actor                  $actor    Who is asking.
	 * @param list<AssignmentStatus> $statuses It must be in one of these. Empty for any.
	 * @return array<string, mixed>
	 * @throws ActionException When there is none.
	 */
	public function find( int $id, Actor $actor, array $statuses = array() ): array {
		$row = $this->assignments->find( $id, $this->get_visible_scope( $actor ) ) ?? throw ActionException::not_found();
		if ( $statuses && ! in_array( $row['status'], array_column( $statuses, 'value' ), true ) ) {
			self::refuse_decided();
		}
		return $row;
	}

	/**
	 * Whether the person may plan this one.
	 *
	 * @param Actor                $actor Who is asking.
	 * @param array<string, mixed> $row   Section, desk and person.
	 */
	public function may_manage( Actor $actor, array $row ): bool {
		return $this->policy->can(
			$actor,
			'manage_assignments',
			array(
				'own'     => $row['assignee_id'] ?? 0,
				'section' => $row['section_id'] ?? 0,
				'desk'    => $row['desk_id'] ?? 0,
			)
		);
	}

	/**
	 * Stops somebody without the right.
	 *
	 * @param Actor                $actor Who is asking.
	 * @param array<string, mixed> $row   Section, desk and person.
	 * @throws ActionException When it is not allowed.
	 */
	public function check_manager( Actor $actor, array $row ): void {
		if ( ! $this->may_manage( $actor, $row ) ) {
			throw ActionException::permission_denied();
		}
	}

	/**
	 * Whether the person is the one who answers for the whole assignment: the reporter, or the photographer when only pictures are wanted.
	 *
	 * @param Actor                $actor Who is asking.
	 * @param array<string, mixed> $row   The assignment.
	 */
	public static function is_worker( Actor $actor, array $row ): bool {
		return $actor->user_id > 0 && ( $row['assignee_id'] ? $row['assignee_id'] : $row['photographer_id'] ) === $actor->user_id;
	}

	/**
	 * Whether the pictures for a text of somebody else still wait for the answer of this person.
	 *
	 * @param Actor                $actor Who is asking.
	 * @param array<string, mixed> $row   The assignment.
	 */
	private static function waits_for_photographer( Actor $actor, array $row ): bool {
		return $actor->user_id > 0 && $row['photographer_id'] === $actor->user_id && ! self::is_worker( $actor, $row )
			&& '' === $row['photographer_answer'] && AssignmentStatus::from( $row['status'] )->is_open();
	}

	/**
	 * People who have not answered yet.
	 *
	 * @param array<string, mixed> $row The assignment.
	 * @return list<int>
	 */
	public static function find_waiting_people( array $row ): array {
		$people = array( $row['assignee_id'], $row['photographer_id'] );
		return array_values( array_filter( $people, static fn( int $id ): bool => ( AssignmentStatus::Offered->value === $row['status'] && self::is_worker( Actor::for_user( $id, Surface::System ), $row ) ) || self::waits_for_photographer( Actor::for_user( $id, Surface::System ), $row ) ) );
	}

	/**
	 * People who work on it. Whoever has said no is not one of them.
	 *
	 * @param array<string, mixed> $row The assignment.
	 * @return list<int>
	 */
	public static function find_workers( array $row ): array {
		return array_values( array_filter( array( $row['assignee_id'], AssignmentStatus::Declined->value === $row['photographer_answer'] ? 0 : $row['photographer_id'] ) ) );
	}

	/**
	 * Yes or no of one of the two. Each answers only for their own part.
	 *
	 * @param array<string, mixed> $input   "assignment_id" and "version".
	 * @param AssignmentStatus     $answer  Accepted or Declined.
	 * @param string               $reason  Why not.
	 * @param ActionContext        $context Who answers.
	 * @return array<string, mixed>
	 * @throws ActionException When it belongs to somebody else or is decided.
	 */
	public function answer( array $input, AssignmentStatus $answer, string $reason, ActionContext $context ): array {
		$row     = $this->find( $input['assignment_id'], $context->actor, array( AssignmentStatus::Offered, AssignmentStatus::Accepted ) );
		$changes = '' === $reason ? array() : array( 'decision_reason' => $reason );
		if ( self::waits_for_photographer( $context->actor, $row ) ) {
			$changes['photographer_answer'] = $answer->value;
		} elseif ( ! self::is_worker( $context->actor, $row ) && $row['photographer_id'] !== $context->actor->user_id ) {
			throw ActionException::permission_denied();
		} elseif ( ! self::is_worker( $context->actor, $row ) || AssignmentStatus::Offered->value !== $row['status'] ) {
			self::refuse_decided();
		} else {
			$changes['status'] = $answer->value;
			if ( AssignmentStatus::Accepted === $answer ) {
				$changes['article_id'] = $this->create_draft( $row );
			}
		}
		$new = $this->update( $row, $input['version'], $changes, $context );
		self::tell( 'assignment_answered', array( 'status' => $answer->value ) + $new, $context, $row['status'] );
		return $this->describe( $new, $context->actor );
	}

	/**
	 * The answer to somebody who comes too late.
	 *
	 * @throws ActionException Always.
	 */
	private static function refuse_decided(): never {
		throw new ActionException( 'wrong_state', esc_html__( 'Somebody has already decided about this.', 'pressylo' ), 409 );
	}

	/**
	 * Checks what was sent.
	 *
	 * @param array<string, mixed> $input What was sent.
	 * @return array<string, mixed> Values by column.
	 * @throws ActionException When something does not exist.
	 */
	public function read( array $input ): array {
		$values = array_intersect_key( $input, self::get_input_fields() );
		$errors = array();
		foreach ( array( 'title', 'place_name' ) as $name ) {
			if ( isset( $values[ $name ] ) ) {
				$values[ $name ] = sanitize_text_field( $values[ $name ] );
			}
		}
		if ( isset( $values['brief'] ) ) {
			$values['brief'] = sanitize_textarea_field( $values['brief'] );
		}
		if ( isset( $values['title'] ) && '' === $values['title'] ) {
			$errors['title'] = esc_html__( 'Please enter a title.', 'pressylo' );
		}
		if ( isset( $values['due_at'] ) ) {
			$values['due_at'] = gmdate( 'Y-m-d H:i:s', (int) strtotime( $values['due_at'] ) );
		}
		if ( ! empty( $values['section_id'] ) && ! term_exists( $values['section_id'], Terms::SECTION ) ) {
			$errors['section_id'] = esc_html__( 'This section does not exist any more.', 'pressylo' );
		}
		if ( ! empty( $values['desk_id'] ) && ! $this->desks->find( $values['desk_id'], AccessScope::everything() ) ) {
			$errors['desk_id'] = esc_html__( 'This desk does not exist any more.', 'pressylo' );
		}
		foreach ( array( 'assignee_id', 'photographer_id' ) as $name ) {
			if ( ! empty( $values[ $name ] ) && ! $this->policy->can( Actor::for_user( $values[ $name ], Surface::System ), 'access_newsroom' ) ) {
				$errors[ $name ] = esc_html__( 'This person does not belong to the newsroom.', 'pressylo' );
			}
		}
		if ( isset( $values['attachment_ids'] ) ) {
			$values['attachment_ids'] = array_values( array_filter( array_unique( $values['attachment_ids'] ), static fn( int $id ): bool => 'attachment' === get_post_type( $id ) ) );
		}
		if ( $errors ) {
			throw ActionException::invalid_input( $errors ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Escaped above, one by one.
		}
		return $values;
	}

	/**
	 * Adds one.
	 *
	 * @param array<string, mixed> $values From read().
	 * @param AssignmentStatus     $status Where it begins.
	 * @param Actor                $actor  Who adds it.
	 * @return array<string, mixed> Its row.
	 * @throws ActionException When it cannot be read again.
	 */
	public function create( array $values, AssignmentStatus $status, Actor $actor ): array {
		$id = $this->assignments->insert(
			array( 'status' => $status->value ) + $values + array(
				'brief'               => '',
				'section_id'          => 0,
				'desk_id'             => 0,
				'assignee_id'         => 0,
				'photographer_id'     => 0,
				'photographer_answer' => '',
				'article_id'          => 0,
				'due_at'              => null,
				'length_words'        => 0,
				'place_name'          => '',
				'attachment_ids'      => array(),
				'decision_reason'     => '',
			),
			$actor->user_id
		);
		return $this->assignments->find( $id, AccessScope::everything() ) ?? throw ActionException::not_found();
	}

	/**
	 * Changes one, writes it down and tells the others.
	 *
	 * @param array<string, mixed> $row     As it is.
	 * @param int                  $version Version that the person has seen.
	 * @param array<string, mixed> $changes New values by column.
	 * @param ActionContext        $context Who does it.
	 * @param string               $event   What happened. Empty for no event.
	 * @return array<string, mixed> The new row.
	 * @throws ActionException When it is gone.
	 */
	public function update( array $row, int $version, array $changes, ActionContext $context, string $event = '' ): array {
		$this->assignments->update( $row['id'], $changes, $version );
		$new = $this->assignments->find( $row['id'], AccessScope::everything() ) ?? throw ActionException::not_found();
		$context->record_change( RecordChange::create( 'assignment', $row['id'], $new['title'], $row, $new, $changes['decision_reason'] ?? '' ) );
		if ( '' !== $event ) {
			self::tell( $event, $new, $context, $row['status'] );
		}
		return $new;
	}

	/**
	 * Raises an event about one.
	 *
	 * @param string               $event   Its name.
	 * @param array<string, mixed> $row     The assignment.
	 * @param ActionContext        $context Who does it.
	 * @param string               $before  Status until now.
	 */
	public static function tell( string $event, array $row, ActionContext $context, string $before = '' ): void {
		$context->raise_event( $event, self::describe_event( $row, $before ) );
	}

	/**
	 * What an event tells about one.
	 *
	 * @param array<string, mixed> $row    The assignment.
	 * @param string               $before Status until now.
	 * @return array<string, mixed>
	 */
	public static function describe_event( array $row, string $before = '' ): array {
		return array(
			'assignment_id' => $row['id'],
			'section_id'    => $row['section_id'],
			'article_id'    => $row['article_id'],
			'status_before' => $before,
			'status'        => $row['status'],
			'version'       => $row['lock_version'],
		);
	}

	/**
	 * Makes the draft when the work begins.
	 *
	 * @param array<string, mixed> $row The assignment.
	 * @return int The article. 0 when only pictures are wanted.
	 * @throws ActionException When WordPress refuses it.
	 */
	public function create_draft( array $row ): int {
		if ( $row['article_id'] || ! $row['assignee_id'] ) {
			return $row['article_id'];
		}
		$writer  = Actor::for_user( $row['assignee_id'], Surface::System );
		$post    = $this->writer->create( $writer, $row['title'] );
		$article = $this->records->get( $post );
		$this->writer->save(
			$post,
			$article,
			$article['lock_version'],
			array_filter(
				array(
					// One of them may have been deleted since the assignment was written.
					'main_section_id' => $row['section_id'] && term_exists( $row['section_id'], Terms::SECTION ) ? $row['section_id'] : 0,
					'desk_id'         => $row['desk_id'] && $this->desks->find( $row['desk_id'], AccessScope::everything() ) ? $row['desk_id'] : 0,
					'place_name'      => $row['place_name'],
				)
			),
			Actor::for_system(),
			state: array( 'due_at' => $row['due_at'] )
		);
		return $post->ID;
	}

	/**
	 * Some of them for the app.
	 *
	 * @param list<array<string, mixed>> $rows  Rows of the table.
	 * @param Actor                      $actor Who is asking.
	 * @return list<array<string, mixed>>
	 */
	public function describe_all( array $rows, Actor $actor ): array {
		cache_users( array_values( array_unique( array_filter( array( ...array_column( $rows, 'assignee_id' ), ...array_column( $rows, 'photographer_id' ), ...array_column( $rows, 'created_by' ) ) ) ) ) );
		_prime_post_caches( array_values( array_unique( array_merge( array(), ...array_column( $rows, 'attachment_ids' ) ) ) ), false );
		return array_map( fn( array $row ): array => $this->describe( $row, $actor ), $rows );
	}

	/**
	 * One for the app.
	 *
	 * @param array<string, mixed> $row   Row of the table.
	 * @param Actor                $actor Who is asking.
	 * @return array<string, mixed>
	 */
	public function describe( array $row, Actor $actor ): array {
		$section = $row['section_id'] ? get_term( $row['section_id'], Terms::SECTION ) : null;
		return array(
			'version'           => $row['lock_version'],
			'section_name'      => $section instanceof WP_Term ? Terms::get_name( $section ) : '',
			'assignee_name'     => StaffAccounts::get_name( $row['assignee_id'] ),
			'photographer_name' => StaffAccounts::get_name( $row['photographer_id'] ),
			'attachments'       => array_map(
				static fn( int $id ): array => array(
					'id'    => $id,
					'title' => get_the_title( $id ),
					'url'   => (string) wp_get_attachment_url( $id ),
				),
				$row['attachment_ids']
			),
			'created_by_name'   => StaffAccounts::get_name( $row['created_by'] ),
			'allowed_actions'   => $this->list_allowed_actions( $row, $actor ),
		) + array_intersect_key( $row, self::get_fields() );
	}

	/**
	 * Buttons that the person may see.
	 *
	 * @param array<string, mixed> $row   The assignment.
	 * @param Actor                $actor Who is asking.
	 * @return list<string>
	 */
	private function list_allowed_actions( array $row, Actor $actor ): array {
		$status     = AssignmentStatus::from( $row['status'] );
		$is_manager = $this->may_manage( $actor, $row );
		$is_worker  = self::is_worker( $actor, $row );
		$is_pitch   = AssignmentStatus::Pitched === $status;
		$actions    = array(
			'decide'   => $is_pitch && $is_manager,
			'withdraw' => $is_pitch && $row['created_by'] === $actor->user_id,
			'answer'   => ( AssignmentStatus::Offered === $status && $is_worker ) || self::waits_for_photographer( $actor, $row ),
			'edit'     => $status->is_open() && $is_manager,
			'complete' => AssignmentStatus::Accepted === $status && ( $is_worker || $is_manager ),
			'cancel'   => $status->is_open() && $is_manager,
		);
		return array_keys( array_filter( $actions ) );
	}
}
