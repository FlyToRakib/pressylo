<?php
/**
 * Something that waits for a person.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Extension;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One line of the Inbox.
 */
final readonly class InboxItem {

	/**
	 * What waits.
	 *
	 * @param int    $record_id   Its id.
	 * @param string $title       What it is called.
	 * @param string $path        Page that shows it.
	 * @param string $waits_since Since when.
	 * @param int    $version     Its version, for the buttons.
	 * @param string $note        One more line, e.g. the section or a reason.
	 * @param string $person_name Who sent it.
	 * @param string $due_at      When it must be done. Empty for no time.
	 * @param string $stage       Stage of an article.
	 */
	public function __construct(
		public int $record_id,
		public string $title,
		public string $path,
		public string $waits_since,
		public int $version = 0,
		public string $note = '',
		public string $person_name = '',
		public string $due_at = '',
		public string $stage = '',
	) {
	}
}
