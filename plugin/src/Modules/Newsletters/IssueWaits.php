<?php
/**
 * Message: an issue waits for a person.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Newsletters;

use Pressylo\Extension\NotificationType;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Notifications\NewNotification;
use Pressylo\Platform\Notifications\Recipients;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The plan has filled it. Somebody must look and send it.
 */
final class IssueWaits extends NotificationType {

	/**
	 * What is needed.
	 *
	 * @param Recipients                $recipients Finds people.
	 * @param NewsletterIssueRepository $issues     The issues.
	 */
	public function __construct( private readonly Recipients $recipients, private readonly NewsletterIssueRepository $issues ) {
	}

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'newsletters.issue_waits';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'A newsletter is ready to be sent', 'pressylo' );
	}

	/**
	 * The event.
	 */
	public function get_event(): string {
		return 'newsletter_issue_waits';
	}

	/**
	 * What is remembered.
	 *
	 * @param array<string, mixed> $payload "issue_id", "name" and "subject".
	 */
	public function describe( array $payload ): NewNotification {
		return new NewNotification(
			"newsletter_issue_waits:{$payload['issue_id']}",
			"newsletters/issues/{$payload['issue_id']}",
			array(
				'name'    => $payload['name'],
				'subject' => $payload['subject'],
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
	 * Others may have done it.
	 */
	public function get_watched_record(): string {
		return 'newsletter_issue';
	}

	/**
	 * Whether nothing waits any more.
	 *
	 * @param int $record_id The record.
	 */
	public function is_done( int $record_id ): bool {
		return 'draft' !== ( $this->issues->find( $record_id, AccessScope::everything() )['status'] ?? '' );
	}

	/**
	 * The words.
	 *
	 * @param array<string, mixed> $content What was remembered.
	 * @return array{title: string, text: string}
	 */
	public function write( array $content ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- The placeholders are filled in later.
		return array(
			'title' => __( 'Ready to send: {name}', 'pressylo' ),
			'text'  => __( '{subject}', 'pressylo' ),
		);
	}

	/**
	 * What the words may use.
	 *
	 * @return array<string, string>
	 */
	public function get_placeholders(): array {
		return array(
			'name'    => __( 'Name of the newsletter', 'pressylo' ),
			'subject' => __( 'Subject of the email', 'pressylo' ),
		);
	}

	/**
	 * Channels that are on at first.
	 *
	 * @return list<string>
	 */
	public function get_start_channels(): array {
		return array( 'push' );
	}

	/**
	 * Others never get it.
	 */
	public function get_permission(): string {
		return 'send_newsletters';
	}
}
