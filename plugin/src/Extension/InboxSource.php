<?php
/**
 * A kind of work for the Inbox.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Extension;

use Pressylo\Platform\Access\Actor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only for things that somebody must do, and that leave the Inbox when they
 * are done. News belongs to the notifications.
 */
interface InboxSource extends Registrable {

	/**
	 * Heading of the group, e.g. "Waiting for approval".
	 */
	public function get_label(): string;

	/**
	 * How many wait for the person. One fast query.
	 *
	 * @param Actor $actor Who is asking.
	 */
	public function count( Actor $actor ): int;

	/**
	 * What waits for the person, the oldest first.
	 *
	 * @param Actor $actor Who is asking.
	 * @param int   $limit Most items.
	 * @return list<InboxItem>
	 */
	public function list( Actor $actor, int $limit ): array;
}
