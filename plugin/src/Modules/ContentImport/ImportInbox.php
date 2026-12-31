<?php
/**
 * Imported articles that wait for a person.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\ContentImport;

use Pressylo\Extension\InboxItem;
use Pressylo\Extension\InboxSource;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\Policy;
use Pressylo\Platform\Data\ListQuery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A group of the Inbox.
 */
final class ImportInbox implements InboxSource {

	/**
	 * What is needed.
	 *
	 * @param ImportedItemRepository $items  All items.
	 * @param Policy                 $policy Rights.
	 */
	public function __construct(
		private readonly ImportedItemRepository $items,
		private readonly Policy $policy,
	) {
	}

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'content_import.items';
	}

	/**
	 * Heading of the group.
	 */
	public function get_label(): string {
		return __( 'Imported, waits for a person', 'pressylo' );
	}

	/**
	 * How many wait.
	 *
	 * @param Actor $actor Who is asking.
	 */
	public function count( Actor $actor ): int {
		return $this->policy->can( $actor, 'publish_articles' ) ? $this->items->count( $this->policy->get_scope( $actor, 'publish_articles' ), array( 'status' => 'waiting' ) ) : 0;
	}

	/**
	 * What waits.
	 *
	 * @param Actor $actor Who is asking.
	 * @param int   $limit Most items.
	 * @return list<InboxItem>
	 */
	public function list( Actor $actor, int $limit ): array {
		$rows = $this->policy->can( $actor, 'publish_articles' ) ? $this->items->list( $this->policy->get_scope( $actor, 'publish_articles' ), new ListQuery( array( 'status' => 'waiting' ), 'id', false, $limit ) )->rows : array();
		return array_map(
			static fn( array $row ): InboxItem => new InboxItem(
				$row['id'],
				$row['title'],
				$row['article_id'] ? "articles/{$row['article_id']}" : 'imports/items',
				$row['created_at'],
				$row['lock_version'],
				$row['wait_reason']
			),
			$rows
		);
	}
}
