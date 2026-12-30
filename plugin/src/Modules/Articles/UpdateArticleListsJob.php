<?php
/**
 * Sorts articles again after a section has moved.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Jobs\BackgroundJob;
use Pressylo\Platform\Jobs\JobProgress;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * An article is also in the lists of all sections above its own.
 */
final class UpdateArticleListsJob extends BackgroundJob {

	public const KEY = 'articles.update_article_lists';

	private const PORTION = 50;

	/**
	 * What is needed.
	 *
	 * @param ArticleSync $sync     Brings the lists up to date.
	 * @param Database    $database Finds the articles.
	 */
	public function __construct(
		private readonly ArticleSync $sync,
		private readonly Database $database,
	) {
	}

	/**
	 * Its name.
	 */
	public function get_key(): string {
		return self::KEY;
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Sort articles again', 'pressylo' );
	}

	/**
	 * Goes through all articles of the section and those below.
	 *
	 * @param array<string, mixed> $arguments "section_id".
	 * @param JobProgress          $progress  Position and time.
	 */
	public function run( array $arguments, JobProgress $progress ): void {
		global $wpdb;
		$below    = get_term_children( (int) $arguments['section_id'], 'category' );
		$sections = array( (int) $arguments['section_id'], ...( is_array( $below ) ? array_values( $below ) : array() ) );
		while ( ! $progress->must_pause() ) {
			$rows = $this->database->select_rows(
				'SELECT DISTINCT r.object_id FROM %i r JOIN %i t ON t.term_taxonomy_id = r.term_taxonomy_id WHERE t.term_id IN (' . Database::list_placeholders( count( $sections ) ) . ') AND r.object_id > %d ORDER BY r.object_id LIMIT %d',
				array( $wpdb->term_relationships, $wpdb->term_taxonomy, ...$sections, (int) ( $progress->get_position()['after_id'] ?? 0 ), self::PORTION )
			);
			$ids  = array_map( intval( ... ), array_column( $rows, 'object_id' ) );
			if ( ! $ids ) {
				$progress->finish();
				return;
			}
			_prime_post_caches( $ids, true, true );
			$progress->save_portion(
				function () use ( $ids ): array {
					foreach ( $ids as $id ) {
						$post = get_post( $id );
						if ( $post instanceof WP_Post && 'post' === $post->post_type ) {
							$this->sync->sync( $post );
						}
					}
					return array( array( 'after_id' => max( $ids ) ), count( $ids ) );
				}
			);
		}
	}
}
