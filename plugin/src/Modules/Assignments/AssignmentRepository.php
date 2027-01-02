<?php
/**
 * Pitches and assignments.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Assignments;

use Pressylo\Extension\Definition;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One table for both, because one becomes the other.
 */
final class AssignmentRepository extends Repository {

	/**
	 * Open assignment of an article.
	 *
	 * @param int $article_id The article.
	 * @return array<string, mixed>|null
	 */
	public function find_open_for_article( int $article_id ): ?array {
		$row = $this->database->select_row( 'SELECT * FROM %i WHERE article_id = %d AND status = %s ORDER BY id DESC LIMIT 1', array( $this->get_full_table_name(), $article_id, AssignmentStatus::Accepted->value ) );
		return $row ? $this->convert_row( $row ) : null;
	}

	/**
	 * Open ones without an article whose deadline lies in a certain time. With an article its own deadline counts.
	 *
	 * @param int $after After this moment.
	 * @param int $until Until this moment.
	 * @return list<array<string, mixed>>
	 */
	public function find_due_without_article( int $after, int $until ): array {
		return array_map(
			$this->convert_row( ... ),
			$this->database->select_rows( "SELECT * FROM %i WHERE due_at > %s AND due_at <= %s AND article_id = 0 AND status IN ('offered','accepted') ORDER BY due_at LIMIT 100", array( $this->get_full_table_name(), gmdate( 'Y-m-d H:i:s', $after ), gmdate( 'Y-m-d H:i:s', $until ) ) )
		);
	}

	/**
	 * Gives everything that is not finished to another person.
	 *
	 * @param int $user_id     Who had it.
	 * @param int $new_user_id Who gets it.
	 * @return int How many.
	 */
	public function give_open_to( int $user_id, int $new_user_id ): int {
		return $this->database->execute(
			'UPDATE %i SET assignee_id = IF( assignee_id = %d, %d, assignee_id ), photographer_id = IF( photographer_id = %d, %d, photographer_id ), lock_version = lock_version + 1 WHERE status IN ( %s, %s ) AND ( assignee_id = %d OR photographer_id = %d )',
			array( $this->get_full_table_name(), $user_id, $new_user_id, $user_id, $new_user_id, AssignmentStatus::Offered->value, AssignmentStatus::Accepted->value, $user_id, $user_id )
		);
	}

	/**
	 * An article was deleted. The assignment stays.
	 *
	 * @param int $article_id The article.
	 */
	public function forget_article( int $article_id ): void {
		$this->database->execute( 'UPDATE %i SET article_id = 0 WHERE article_id = %d', array( $this->get_full_table_name(), $article_id ) );
	}

	/**
	 * Filters of the list.
	 *
	 * @return array<string, string>
	 */
	protected function get_filters(): array {
		return array(
			'assignment_id'   => 'id',
			'status'          => 'status',
			'section_id'      => 'section_id',
			'desk_id'         => 'desk_id',
			'assignee_id'     => 'assignee_id',
			'photographer_id' => 'photographer_id',
			'article_id'      => 'article_id',
			'created_by'      => 'created_by',
		);
	}

	/**
	 * Filters with a moment, and for the one who must answer.
	 *
	 * @param string       $filter     Name of the filter.
	 * @param mixed        $wanted     What is wanted.
	 * @param list<string> $conditions Conditions so far.
	 * @param list<mixed>  $values     Values so far.
	 */
	protected function add_special_filter( string $filter, mixed $wanted, array &$conditions, array &$values ): bool {
		if ( 'worker_id' === $filter ) {
			$conditions[] = '( assignee_id = %d OR photographer_id = %d )';
			array_push( $values, $wanted, $wanted );
			return true;
		}
		// The reporter answers for the assignment, the photographer beside them only for the pictures.
		if ( 'waits_for' === $filter ) {
			$conditions[] = "( ( status = 'offered' AND ( assignee_id = %d OR ( assignee_id = 0 AND photographer_id = %d ) ) ) OR ( status IN ('offered','accepted') AND assignee_id > 0 AND assignee_id <> %d AND photographer_id = %d AND photographer_answer = '' ) )";
			array_push( $values, $wanted, $wanted, $wanted, $wanted );
			return true;
		}
		$comparisons = array(
			'due_from'  => 'due_at >= %s',
			'due_until' => 'due_at <= %s',
		);
		if ( ! isset( $comparisons[ $filter ] ) ) {
			return false;
		}
		$conditions[] = $comparisons[ $filter ];
		$values[]     = $wanted;
		return true;
	}

	/**
	 * Orders of the list.
	 *
	 * @return array<string, string>
	 */
	protected function get_sorts(): array {
		return array(
			'id'  => 'id',
			'due' => 'due_at',
		);
	}

	/**
	 * Some have no deadline.
	 *
	 * @return list<string>
	 */
	protected function get_empty_sorts(): array {
		return array( 'due' );
	}

	/**
	 * Where it belongs.
	 *
	 * @return array<string, string>
	 */
	protected function get_scope_columns(): array {
		return array(
			'own'     => 'assignee_id',
			'section' => 'section_id',
			'desk'    => 'desk_id',
		);
	}

	/**
	 * Photographers and those who wrote it see it too.
	 *
	 * @param AccessScope $scope   What the person may see.
	 * @param string[]    $choices Conditions so far.
	 * @param list<mixed> $values  Values so far.
	 */
	protected function add_special_scope( AccessScope $scope, array &$choices, array &$values ): void {
		foreach ( $scope->get_ids( 'own' ) as $user_id ) {
			array_push( $choices, 'photographer_id = %d', 'created_by = %d' );
			array_push( $values, $user_id, $user_id );
		}
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'assignments';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'id'                  => 'int',
			'title'               => 'text',
			'brief'               => 'text',
			'section_id'          => 'int',
			'desk_id'             => 'int',
			'assignee_id'         => 'int',
			'photographer_id'     => 'int',
			'photographer_answer' => 'text',
			'article_id'          => 'int',
			'status'              => 'text',
			'due_at'              => 'text',
			'length_words'        => 'int',
			'place_name'          => 'text',
			'attachment_ids'      => 'json',
			'decision_reason'     => 'text',
			'created_at'          => 'text',
			'created_by'          => 'int',
			'updated_at'          => 'text',
			'lock_version'        => 'int',
		);
	}

	/**
	 * Definition of the table.
	 */
	public static function get_table_definition(): string {
		return '
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				title varchar(300) NOT NULL,
				brief text NOT NULL,
				section_id bigint(20) unsigned NOT NULL,
				desk_id bigint(20) unsigned NOT NULL,
				assignee_id bigint(20) unsigned NOT NULL,
				photographer_id bigint(20) unsigned NOT NULL,
				photographer_answer varchar(20) NOT NULL,
				article_id bigint(20) unsigned NOT NULL,
				status varchar(20) NOT NULL,
				due_at datetime NULL,
				length_words int(10) unsigned NOT NULL,
				place_name varchar(200) NOT NULL,
				attachment_ids text NOT NULL,
				decision_reason varchar(500) NOT NULL,
				created_at datetime NOT NULL,
				created_by bigint(20) unsigned NOT NULL,
				updated_at datetime NOT NULL,
				lock_version int(10) unsigned NOT NULL,
				PRIMARY KEY  (id),
				KEY assignee_id (assignee_id,status),
				KEY photographer_id (photographer_id,status),
				KEY section_id (section_id,status),
				KEY desk_id (desk_id,status),
				KEY status (status,id),
				KEY article_id (article_id),
				KEY due_at (due_at)';
	}
}
