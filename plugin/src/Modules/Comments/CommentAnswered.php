<?php
/**
 * Message: somebody has answered my comment.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Comments;

use Pressylo\Extension\NotificationType;
use Pressylo\Platform\Notifications\NewNotification;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * For readers with an account, and for the staff.
 */
final class CommentAnswered extends NotificationType {

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'comments.comment_answered';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'An answer to my comment', 'pressylo' );
	}

	/**
	 * The event.
	 */
	public function get_event(): string {
		return 'comment_approved';
	}

	/**
	 * What is remembered.
	 *
	 * @param array<string, mixed> $payload See Comments::announce().
	 */
	public function describe( array $payload ): ?NewNotification {
		if ( ! $payload['answered_user_id'] || $payload['answered_user_id'] === $payload['user_id'] ) {
			return null;
		}
		return new NewNotification(
			"comment_answered:{$payload['comment_id']}",
			(string) add_query_arg( 'p', $payload['article_id'], home_url( '/' ) ) . "#comment-{$payload['comment_id']}",
			array(
				'name'     => wp_specialchars_decode( get_comment_author( $payload['comment_id'] ), ENT_QUOTES ),
				'headline' => wp_specialchars_decode( get_the_title( $payload['article_id'] ), ENT_QUOTES ),
			),
			'comment',
			$payload['comment_id']
		);
	}

	/**
	 * Whoever wrote the first one.
	 *
	 * @param array<string, mixed> $payload As above.
	 * @return list<int>
	 */
	public function get_recipients( array $payload ): array {
		return array( $payload['answered_user_id'] );
	}

	/**
	 * The words.
	 *
	 * @param array<string, mixed> $content What was remembered.
	 * @return array{title: string, text: string}
	 */
	public function write( array $content ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- The placeholders are filled in later.
		return array(
			'title' => __( '{name} has answered you', 'pressylo' ),
			'text'  => __( 'Below "{headline}".', 'pressylo' ),
		);
	}

	/**
	 * What the words may use.
	 *
	 * @return array<string, string>
	 */
	public function get_placeholders(): array {
		return array(
			'name'     => __( 'Name of the person who answered', 'pressylo' ),
			'headline' => __( 'Headline of the article', 'pressylo' ),
		);
	}

	/**
	 * Readers get it on their page.
	 */
	public function is_for_readers(): bool {
		return true;
	}
}
