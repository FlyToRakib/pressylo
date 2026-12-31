<?php
/**
 * Message: an issue has gone out.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Newsletters;

use Pressylo\Extension\NotificationType;
use Pressylo\Platform\Notifications\NewNotification;
use Pressylo\Platform\Notifications\Recipients;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * With the numbers.
 */
final class IssueSent extends NotificationType {

	/**
	 * What is needed.
	 *
	 * @param Recipients $recipients Finds people.
	 */
	public function __construct( private readonly Recipients $recipients ) {
	}

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'newsletters.issue_sent';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'A newsletter was sent', 'pressylo' );
	}

	/**
	 * The event.
	 */
	public function get_event(): string {
		return 'newsletter_sent';
	}

	/**
	 * What is remembered.
	 *
	 * @param array<string, mixed> $payload "issue_id", "subject", "sent_count" and "failed_count".
	 */
	public function describe( array $payload ): NewNotification {
		return new NewNotification(
			"newsletter_sent:{$payload['issue_id']}",
			"newsletters/issues/{$payload['issue_id']}",
			array(
				'subject' => $payload['subject'],
				'sent'    => $payload['sent_count'],
				'failed'  => $payload['failed_count'],
			),
			'newsletter_issue',
			$payload['issue_id']
		);
	}

	/**
	 * Those who may send.
	 *
	 * @param array<string, mixed> $payload As above.
	 * @return list<int>
	 */
	public function get_recipients( array $payload ): array {
		return $this->recipients->find_with_permission( 'send_newsletters' );
	}

	/**
	 * The words.
	 *
	 * @param array<string, mixed> $content What was remembered.
	 * @return array{title: string, text: string}
	 */
	public function write( array $content ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- The placeholders are filled in later.
		return array(
			'title' => __( 'Sent: {subject}', 'pressylo' ),
			'text'  => __( '{sent} people got it, {failed} did not.', 'pressylo' ),
		);
	}

	/**
	 * What the words may use.
	 *
	 * @return array<string, string>
	 */
	public function get_placeholders(): array {
		return array(
			'subject' => __( 'Subject of the email', 'pressylo' ),
			'sent'    => __( 'How many people got it', 'pressylo' ),
			'failed'  => __( 'How many did not', 'pressylo' ),
		);
	}

	/**
	 * Others never get it.
	 */
	public function get_permission(): string {
		return 'send_newsletters';
	}
}
