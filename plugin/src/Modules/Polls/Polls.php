<?php
/**
 * Rules of polls.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Polls;

use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\RecordChange;
use Pressylo\Platform\Data\Moment;
use Pressylo\Platform\Forms\PublicForms;
use Pressylo\Platform\PageCache\ChangedPages;
use Pressylo\Platform\PageCache\PageCacheCleaner;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What is allowed, and what readers see.
 */
final class Polls {

	public const STATES = array( 'draft', 'published', 'archived' );

	/**
	 * What is needed.
	 *
	 * @param PollRepository   $polls   All polls.
	 * @param PageCacheCleaner $cleaner Clears pages.
	 */
	public function __construct(
		private readonly PollRepository $polls,
		private readonly PageCacheCleaner $cleaner,
	) {
	}

	/**
	 * A poll.
	 *
	 * @param int $id Its id.
	 * @return array<string, mixed>
	 * @throws ActionException When it does not exist.
	 */
	public function find( int $id ): array {
		return $this->polls->find( $id, AccessScope::everything() ) ?? throw ActionException::not_found();
	}

	/**
	 * Fields that a person fills in.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_input_fields(): array {
		return array(
			'question' => InputFields::text( 300, 1 ),
			'answers'  => array(
				'type'     => 'array',
				'minItems' => 2,
				'maxItems' => 10,
				'items'    => InputFields::text( 200, 1 ),
			),
			'ends_at'  => array(
				'type'    => array( 'string', 'null' ),
				'format'  => 'date-time',
				'default' => null,
			),
		);
	}

	/**
	 * Saves a poll.
	 *
	 * @param int                  $id      Its id, 0 for a new one.
	 * @param array<string, mixed> $input   Fields of get_input_fields(), and "version".
	 * @param int                  $user_id Who saves it.
	 * @return array<string, mixed> What describe() says.
	 * @throws ActionException When something is wrong.
	 */
	public function save( int $id, array $input, int $user_id ): array {
		$question = sanitize_text_field( $input['question'] );
		$answers  = array_values( array_unique( array_filter( array_map( sanitize_text_field( ... ), $input['answers'] ), static fn( string $answer ): bool => '' !== $answer ) ) );
		$errors   = array();
		if ( '' === $question ) {
			$errors['question'] = esc_html__( 'Please enter a question.', 'pressylo' );
		}
		if ( count( $answers ) < 2 ) {
			$errors['answers'] = esc_html__( 'Please enter two different answers or more.', 'pressylo' );
		}
		if ( $errors ) {
			throw ActionException::invalid_input( $errors ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Escaped above.
		}
		$values = array(
			'question' => $question,
			'ends_at'  => $input['ends_at'] ? gmdate( 'Y-m-d H:i:s', (int) strtotime( $input['ends_at'] ) ) : null,
		);
		if ( ! $id ) {
			$id = $this->polls->insert( $values + array( 'status' => 'draft' ), $user_id );
			$this->polls->save_options( $id, $answers );
			return $this->describe( $this->find( $id ) );
		}
		$old = $this->describe( $this->find( $id ) );
		if ( array_column( $old['options'], 'text' ) !== $answers || $old['question'] !== $question ) {
			if ( $old['vote_count'] > 0 ) {
				throw new ActionException( 'poll_has_votes', esc_html__( 'Readers have voted already. Now you can change only when it ends.', 'pressylo' ), 409 );
			}
			$this->polls->save_options( $id, $answers );
		}
		$this->polls->update( $id, $values, $input['version'] );
		$this->clear_pages();
		return $this->describe( $this->find( $id ) );
	}

	/**
	 * Publishes or ends a poll.
	 *
	 * @param array<string, mixed> $row     The poll.
	 * @param int                  $version What the person has seen.
	 * @param string               $status  "published" or "archived".
	 * @param ActionContext        $context Who wants it.
	 * @return array<string, mixed> What describe() says.
	 */
	public function change_status( array $row, int $version, string $status, ActionContext $context ): array {
		$changes = array( 'status' => $status );
		if ( 'published' === $status ) {
			$changes['published_at'] = $row['published_at'] ?? gmdate( 'Y-m-d H:i:s' );
		}
		$this->polls->update( $row['id'], $changes, $version );
		$context->record_change( RecordChange::create( 'poll', $row['id'], $row['question'], array( 'status' => $row['status'] ), array( 'status' => $status ) ) );
		$this->clear_pages();
		return $this->describe( $this->find( $row['id'] ) );
	}

	/**
	 * A poll can stand on any page.
	 */
	private function clear_pages(): void {
		$this->cleaner->clear( new ChangedPages( is_all: true ) );
	}

	/**
	 * Whether readers can vote.
	 *
	 * @param array<string, mixed> $row The poll.
	 */
	public static function is_open( array $row ): bool {
		return 'published' === $row['status'] && ( ! $row['ends_at'] || (int) strtotime( "{$row['ends_at']} UTC" ) > time() );
	}

	/**
	 * Schema of describe().
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		$number = array( 'type' => 'integer' );
		return array(
			'id'           => $number,
			'version'      => $number,
			'question'     => array( 'type' => 'string' ),
			'status'       => InputFields::choice( self::STATES ),
			'is_open'      => InputFields::flag(),
			'ends_at'      => array( 'type' => array( 'string', 'null' ) ),
			'published_at' => array( 'type' => array( 'string', 'null' ) ),
			'vote_count'   => $number,
			'options'      => self::get_option_schema(),
		);
	}

	/**
	 * Schema of the answers.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_option_schema(): array {
		return InputFields::describe_list(
			array(
				'id'         => array( 'type' => 'integer' ),
				'text'       => array( 'type' => 'string' ),
				'vote_count' => array( 'type' => 'integer' ),
				'percent'    => array( 'type' => 'integer' ),
			)
		);
	}

	/**
	 * A poll for people and programs.
	 *
	 * @param array<string, mixed>                                               $row     The poll.
	 * @param list<array{id: int, text: string, vote_count: int}>|null $options Its answers, when they are known.
	 * @return array<string, mixed>
	 */
	public function describe( array $row, ?array $options = null ): array {
		$options ??= $this->polls->find_options( array( $row['id'] ) )[ $row['id'] ];
		$sum       = array_sum( array_column( $options, 'vote_count' ) );
		return array(
			'id'           => $row['id'],
			'version'      => $row['lock_version'],
			'question'     => $row['question'],
			'status'       => $row['status'],
			'is_open'      => self::is_open( $row ),
			'ends_at'      => $row['ends_at'] ? Moment::format( $row['ends_at'] ) : null,
			'published_at' => $row['published_at'] ? Moment::format( $row['published_at'] ) : null,
			'vote_count'   => $sum,
			'options'      => array_map( static fn( array $option ): array => $option + array( 'percent' => $sum ? (int) round( 100 * $option['vote_count'] / $sum ) : 0 ), $options ),
		);
	}

	/**
	 * A poll that readers may see.
	 *
	 * @param int $id Its id. 0 for the newest that is open.
	 * @return array<string, mixed>|null What describe() says.
	 */
	public function find_public( int $id ): ?array {
		$row = $id ? $this->polls->find( $id, AccessScope::everything() ) : $this->polls->find_current();
		return $row && 'draft' !== $row['status'] ? $this->describe( $row ) : null;
	}

	/**
	 * Prints a poll. Nothing when there is none.
	 *
	 * @param int $id Its id. 0 for the newest that is open.
	 */
	public function print( int $id ): void {
		$poll = $this->find_public( $id );
		if ( ! $poll ) {
			return;
		}
		PublicForms::enqueue();
		wp_enqueue_script(
			'pressylo-poll',
			plugins_url( 'assets/poll.js', PRESSYLO_FILE ),
			array(),
			PRESSYLO_VERSION,
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
		require dirname( PRESSYLO_FILE ) . '/templates/poll.php';
	}
}
