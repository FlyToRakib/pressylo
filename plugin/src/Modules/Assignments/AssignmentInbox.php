<?php
/**
 * Assignments that wait for an answer.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Assignments;

use Pressylo\Extension\InboxItem;
use Pressylo\Extension\InboxSource;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\Policy;
use Pressylo\Platform\Accounts\StaffAccounts;
use Pressylo\Platform\Data\ListQuery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * For the person who shall do them.
 */
final class AssignmentInbox implements InboxSource {

	/**
	 * What is needed.
	 *
	 * @param AssignmentRepository $rows   Rows of the table.
	 * @param Policy               $policy Rights and limits.
	 */
	public function __construct(
		private readonly AssignmentRepository $rows,
		private readonly Policy $policy,
	) {
	}

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'assignments.offers';
	}

	/**
	 * Heading of the group.
	 */
	public function get_label(): string {
		return __( 'Assignments for you', 'pressylo' );
	}

	/**
	 * How many wait.
	 *
	 * @param Actor $actor Who is asking.
	 */
	public function count( Actor $actor ): int {
		list( $scope, $filters ) = $this->get_search( $actor );
		return $scope->is_empty() ? 0 : $this->rows->count( $scope, $filters );
	}

	/**
	 * What waits.
	 *
	 * @param Actor $actor Who is asking.
	 * @param int   $limit Most items.
	 * @return list<InboxItem>
	 */
	public function list( Actor $actor, int $limit ): array {
		list( $scope, $filters ) = $this->get_search( $actor );
		$rows                    = $scope->is_empty() ? array() : $this->rows->list( $scope, new ListQuery( $filters, 'id', false, $limit ) )->rows;
		cache_users( array_values( array_unique( array_filter( array_column( $rows, 'created_by' ) ) ) ) );
		return array_map(
			static fn( array $row ): InboxItem => new InboxItem( $row['id'], $row['title'], "assignments?item={$row['id']}", $row['created_at'], $row['lock_version'], mb_substr( $row['brief'], 0, 200 ), StaffAccounts::get_name( $row['created_by'] ), (string) $row['due_at'] ),
			$rows
		);
	}

	/**
	 * Which ones wait for the person.
	 *
	 * @param Actor $actor Who is asking.
	 * @return array{AccessScope, array<string, mixed>}
	 */
	private function get_search( Actor $actor ): array {
		return array(
			$this->policy->can( $actor, 'access_newsroom' ) ? AccessScope::everything() : AccessScope::nothing(),
			array(
				'status'      => AssignmentStatus::Offered->value,
				'answered_by' => $actor->user_id,
			),
		);
	}
}
