<?php
/**
 * One email before it is sent.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Mail;

use Pressylo\Platform\Jobs\JobRunner;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only words. The design comes from EmailLayout.
 */
final readonly class EmailMessage {

	/**
	 * What is sent.
	 *
	 * @param string                $recipient    Email address.
	 * @param string                $type         E.g. "account_invitation".
	 * @param string                $locale       Language of the text.
	 * @param string                $subject      One line.
	 * @param list<string>          $lines        Paragraphs.
	 * @param string                $button_label Words on the button, or empty.
	 * @param string                $button_url   Where the button leads.
	 * @param array<string, string> $facts        Details below the text, by label.
	 * @param bool                  $is_requested The person waits for it now, e.g. for a code. It is sent in any case.
	 * @param int                   $user_id      Whose account it is about, or 0.
	 * @param string                $record_type  What it is about, e.g. "article".
	 * @param int                   $record_id    Its id.
	 * @param int                   $priority     Small numbers are sent first, see JobRunner.
	 * @param string                $log_subject  Words for the log when the subject holds a secret.
	 * @param string                $reply_address Who gets the answer. Only when it is sent at once.
	 */
	public function __construct(
		public string $recipient,
		public string $type,
		public string $locale,
		public string $subject,
		public array $lines,
		public string $button_label = '',
		public string $button_url = '',
		public array $facts = array(),
		public bool $is_requested = false,
		public int $user_id = 0,
		public string $record_type = '',
		public int $record_id = 0,
		public int $priority = JobRunner::PRIORITY_NORMAL,
		public string $log_subject = '',
		public string $reply_address = '',
	) {
	}
}
