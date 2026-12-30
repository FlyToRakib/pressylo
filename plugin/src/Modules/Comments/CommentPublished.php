<?php
/**
 * Message: my comment is on the website.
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
 * Only for one that had to wait.
 */
final class CommentPublished extends NotificationType {

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'comments.comment_published';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'My comment is on the website', 'pressylo' );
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
		return $payload['has_waited'] && $payload['user_id'] ? new NewNotification( "comment_approved:{$payload['comment_id']}", (string) add_query_arg( 'p', $payload['article_id'], home_url( '/' ) ) . "#comment-{$payload['comment_id']}", array( 'headline' => wp_specialchars_decode( get_the_title( $payload['article_id'] ), ENT_QUOTES ) ), 'comment', $payload['comment_id'] ) : null;
	}

	/**
	 * Whoever wrote it.
	 *
	 * @param array<string, mixed> $payload As above.
	 * @return list<int>
	 */
	public function get_recipients( array $payload ): array {
		return array( $payload['user_id'] );
	}

	/**
	 * The words.
	 *
	 * @param array<string, mixed> $content What was remembered.
	 * @return array{title: string, text: string}
	 */
	public function write( array $content ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- The placeholders are filled in later.
		return array(
			'title' => __( 'Your comment is on the website', 'pressylo' ),
			'text'  => __( 'It stands below "{headline}".', 'pressylo' ),
		);
	}

	/**
	 * What the words may use.
	 *
	 * @return array<string, string>
	 */
	public function get_placeholders(): array {
		return array(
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
