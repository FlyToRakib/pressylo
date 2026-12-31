<?php
/**
 * A post shows an old state of an article.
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
 * It cannot change by itself.
 */
final class SocialPostOutdated extends NotificationType {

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
		return 'social_publishing.social_post_outdated';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'A post in a social network is old', 'pressylo' );
	}

	/**
	 * The event.
	 */
	public function get_event(): string {
		return 'social_post_became_outdated';
	}

	/**
	 * What is remembered.
	 *
	 * @param array<string, mixed> $payload "article_id", "reason" and "networks".
	 */
	public function describe( array $payload ): NewNotification {
		$title = get_the_title( $payload['article_id'] );
		return new NewNotification(
			"social_post_outdated:{$payload['article_id']}:" . gmdate( 'YmdHi' ),
			"articles/{$payload['article_id']}",
			array(
				'headline' => wp_specialchars_decode( $title, ENT_QUOTES ),
				'reason'   => $payload['reason'],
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
	public function write( array $content ): array {
		return array(
			'title' => __( 'Look at the posts: {headline}', 'pressylo' ),
			'text'  => match ( $content['reason'] ?? '' ) {
				'withdrawn'  => __( 'The article is not public any more, but its posts in social networks are still there.', 'pressylo' ),
				'correction' => __( 'The article was corrected. Its posts in social networks still show the old state.', 'pressylo' ),
				default      => __( 'The headline has changed. Posts in social networks still show the old one.', 'pressylo' ),
			},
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
	 * Others never get it.
	 */
	public function get_permission(): string {
		return 'publish_social';
	}
}
