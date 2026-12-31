<?php
/**
 * A post was not sent.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\SocialPublishing;

use Pressylo\Extension\NotificationType;
use Pressylo\Modules\Articles\ArticleAccess;
use Pressylo\Modules\Articles\ArticleRecords;
use Pressylo\Platform\Notifications\NewNotification;
use Pressylo\Platform\Notifications\Recipients;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * For those who post.
 */
final class SocialPostFailed extends NotificationType {

	/**
	 * What is needed.
	 *
	 * @param Recipients     $recipients Finds people.
	 * @param ArticleRecords $records    Where an article belongs.
	 */
	public function __construct(
		private readonly Recipients $recipients,
		private readonly ArticleRecords $records,
	) {
	}

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'social_publishing.social_post_failed';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'A post in a social network failed', 'pressylo' );
	}

	/**
	 * The event.
	 */
	public function get_event(): string {
		return 'social_post_failed';
	}

	/**
	 * What is remembered.
	 *
	 * @param array<string, mixed> $payload "social_post_id", "article_id", "network" and "problem".
	 */
	public function describe( array $payload ): NewNotification {
		$title = get_the_title( $payload['article_id'] );
		return new NewNotification(
			"social_post_failed:{$payload['social_post_id']}:" . gmdate( 'YmdHi' ),
			"articles/{$payload['article_id']}",
			array(
				'headline' => wp_specialchars_decode( $title, ENT_QUOTES ),
				'problem'  => wp_specialchars_decode( $payload['problem'], ENT_QUOTES ),
			),
			'post',
			$payload['article_id']
		);
	}

	/**
	 * Those who may post this article.
	 *
	 * @param array<string, mixed> $payload As above.
	 * @return list<int>
	 */
	public function get_recipients( array $payload ): array {
		$post = get_post( $payload['article_id'] );
		return $post instanceof WP_Post ? $this->recipients->find_with_permission( 'publish_social', ArticleAccess::get_record_scope( $this->records->get( $post ) ) ) : array();
	}

	/**
	 * The words.
	 *
	 * @param array<string, mixed> $content What was remembered.
	 * @return array{title: string, text: string}
	 */
	public function write( array $content ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- The placeholders are filled in later.
		return array(
			'title' => __( 'Not posted: {headline}', 'pressylo' ),
			'text'  => __( '{problem}', 'pressylo' ),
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
			'problem'  => __( 'What is wrong', 'pressylo' ),
		);
	}

	/**
	 * Others never get it.
	 */
	public function get_permission(): string {
		return 'publish_social';
	}
}
