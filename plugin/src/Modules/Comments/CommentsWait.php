<?php
/**
 * Message: comments wait for approval.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Comments;

use Pressylo\Extension\NotificationType;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Notifications\NewNotification;
use Pressylo\Platform\Notifications\Recipients;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * At most one in an hour.
 */
final class CommentsWait extends NotificationType {

	/**
	 * What is needed.
	 *
	 * @param Recipients        $recipients Finds people.
	 * @param CommentRepository $comments   The comments.
	 */
	public function __construct( private readonly Recipients $recipients, private readonly CommentRepository $comments ) {
	}

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'comments.comments_wait';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Comments of readers wait', 'pressylo' );
	}

	/**
	 * The event.
	 */
	public function get_event(): string {
		return 'comment_received';
	}

	/**
	 * What is remembered.
	 *
	 * @param array<string, mixed> $payload "comment_id" and "article_id".
	 */
	public function describe( array $payload ): NewNotification {
		return new NewNotification( 'comments_wait:' . gmdate( 'Y-m-d H' ), 'comments?state=waiting', array(), 'comment', $payload['comment_id'], 'comments_wait' );
	}

	/**
	 * Everybody who may approve them.
	 *
	 * @param array<string, mixed> $payload As above.
	 * @return list<int>
	 */
	public function get_recipients( array $payload ): array {
		return $this->recipients->find_with_permission( 'moderate_comments' );
	}

	/**
	 * Others may have done it.
	 */
	public function get_watched_record(): string {
		return 'comment';
	}

	/**
	 * Whether nothing waits any more.
	 *
	 * @param int $record_id The record.
	 */
	public function is_done( int $record_id ): bool {
		return 0 === $this->comments->count_waiting( AccessScope::everything() );
	}

	/**
	 * The words.
	 *
	 * @param array<string, mixed> $content What was remembered.
	 * @return array{title: string, text: string}
	 */
	public function write( array $content ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- The placeholders are filled in later.
		return array(
			'title' => __( 'Comments of readers wait', 'pressylo' ),
			'text'  => __( 'Please approve them or take them away.', 'pressylo' ),
		);
	}

	/**
	 * Others never get it.
	 */
	public function get_permission(): string {
		return 'moderate_comments';
	}
}
