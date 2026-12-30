<?php
/**
 * What is remembered about an event.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Notifications;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Names and numbers, no finished text. So a changed headline is right.
 */
final readonly class NewNotification {

	/**
	 * What happened.
	 *
	 * @param string               $event_key   The same event never makes two messages for one person.
	 * @param string               $path        Page of the Newsroom that it opens, or a full address of the website.
	 * @param array<string, mixed> $content     Values for the words.
	 * @param string               $record_type What it is about, e.g. "article".
	 * @param int                  $record_id   Its id.
	 * @param string               $group_key   Messages with the same key become one line.
	 */
	public function __construct(
		public string $event_key,
		public string $path,
		public array $content = array(),
		public string $record_type = '',
		public int $record_id = 0,
		public string $group_key = '',
	) {
	}
}
