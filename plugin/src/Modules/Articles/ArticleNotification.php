<?php
/**
 * A message about an article.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

use Pressylo\Extension\NotificationType;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Notifications\NewNotification;
use Pressylo\Platform\Notifications\Recipients;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only those get it who may see the article, also some hours later.
 */
abstract class ArticleNotification extends NotificationType {

	/**
	 * What is needed.
	 *
	 * @param ArticleRecords $records    Rows of articles.
	 * @param ArticleAccess  $access     Who may do what.
	 * @param Recipients     $recipients Finds people by their rights.
	 */
	public function __construct(
		protected readonly ArticleRecords $records,
		protected readonly ArticleAccess $access,
		protected readonly Recipients $recipients,
	) {
	}

	/**
	 * What is remembered about an article. Null when it is gone.
	 *
	 * @param int                  $article_id The article.
	 * @param string               $event_key  Unique for this event.
	 * @param array<string, mixed> $content    Further values for the words.
	 * @param string               $path       Page to open. Empty for the article.
	 */
	protected function create( int $article_id, string $event_key, array $content = array(), string $path = '' ): ?NewNotification {
		$post = get_post( $article_id );
		if ( ! $post instanceof WP_Post ) {
			return null;
		}
		$content += array(
			'headline'     => '' === $post->post_title ? __( 'Without headline', 'pressylo' ) : $post->post_title,
			'is_embargoed' => ArticleVisibility::is_under_embargo( $this->records->get( $post ) ),
		);
		return new NewNotification( $event_key, '' === $path ? "articles/{$article_id}" : $path, $content, 'post', $article_id );
	}

	/**
	 * Row of an article. Null when it is gone.
	 *
	 * @param int $article_id The article.
	 * @return array<string, mixed>|null
	 */
	protected function find_row( int $article_id ): ?array {
		$post = get_post( $article_id );
		return $post instanceof WP_Post ? $this->records->get( $post ) : null;
	}

	/**
	 * People who may do something with this article.
	 *
	 * @param int    $article_id The article.
	 * @param string $permission E.g. "publish_articles".
	 * @return list<int>
	 */
	protected function find_people( int $article_id, string $permission ): array {
		$row = $this->find_row( $article_id );
		return $row ? $this->recipients->find_with_permission( $permission, ArticleAccess::get_record_scope( $row ) ) : array();
	}

	/**
	 * The writer.
	 *
	 * @param int $article_id The article.
	 * @return list<int>
	 */
	protected function find_writer( int $article_id ): array {
		return array_values( array_filter( array( $this->find_row( $article_id )['author_id'] ?? 0 ) ) );
	}

	/**
	 * What the words may use.
	 *
	 * @return array<string, string>
	 */
	public function get_placeholders(): array {
		return array( 'headline' => __( 'Headline of the article', 'pressylo' ) );
	}

	/**
	 * Whether the person may still see the article.
	 *
	 * @param array<string, mixed> $notification Row of the table.
	 * @param Actor                $actor        Who gets it.
	 */
	public function may_see( array $notification, Actor $actor ): bool {
		$row = $this->find_row( (int) $notification['record_id'] );
		return $row && $this->access->get_visible_scope( $actor )->contains( ArticleAccess::get_record_scope( $row ) );
	}

	/**
	 * Nothing about an embargo lies on a table for everybody to read.
	 *
	 * @param array<string, mixed> $content What was remembered.
	 */
	public function is_public( array $content ): bool {
		return empty( $content['is_embargoed'] );
	}
}
