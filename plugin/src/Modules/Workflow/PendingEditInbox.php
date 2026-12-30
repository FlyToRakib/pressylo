<?php
/**
 * Suggested changes that the person can decide.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Workflow;

use Pressylo\Extension\InboxItem;
use Pressylo\Extension\InboxSource;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\Policy;
use Pressylo\Platform\Accounts\StaffAccounts;
use Pressylo\Platform\Data\ListQuery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One line for each suggestion.
 */
final class PendingEditInbox implements InboxSource {

	/**
	 * What is needed.
	 *
	 * @param PendingEditRepository $edits  All suggestions.
	 * @param Policy                $policy Rights and limits.
	 */
	public function __construct(
		private readonly PendingEditRepository $edits,
		private readonly Policy $policy,
	) {
	}

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'workflow.pending_edits';
	}

	/**
	 * Heading of the group.
	 */
	public function get_label(): string {
		return __( 'Suggested changes', 'pressylo' );
	}

	/**
	 * How many wait.
	 *
	 * @param Actor $actor Who is asking.
	 */
	public function count( Actor $actor ): int {
		$scope = $this->policy->get_scope( $actor, 'edit_published_articles' );
		return $scope->is_empty() ? 0 : $this->edits->count( $scope, array( 'status' => PendingEditRepository::WAITING ) );
	}

	/**
	 * What waits.
	 *
	 * @param Actor $actor Who is asking.
	 * @param int   $limit Most items.
	 * @return list<InboxItem>
	 */
	public function list( Actor $actor, int $limit ): array {
		$scope = $this->policy->get_scope( $actor, 'edit_published_articles' );
		$rows  = $scope->is_empty() ? array() : $this->edits->list( $scope, new ListQuery( array( 'status' => PendingEditRepository::WAITING ), 'id', false, $limit ) )->rows;
		_prime_post_caches( array_column( $rows, 'article_id' ), false, false );
		return array_map(
			static fn( array $row ): InboxItem => new InboxItem(
				$row['id'],
				get_post( $row['article_id'] )->post_title ?? '',
				"articles/{$row['article_id']}/changes/{$row['id']}",
				$row['created_at'],
				$row['lock_version'],
				$row['note'],
				StaffAccounts::get_name( $row['created_by'] )
			),
			$rows
		);
	}
}
