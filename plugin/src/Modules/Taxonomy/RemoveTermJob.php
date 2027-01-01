<?php
/**
 * Moves all articles of a section or topic, then deletes it.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Taxonomy;

use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Events\Events;
use Pressylo\Platform\Jobs\BackgroundJob;
use Pressylo\Platform\Jobs\JobProgress;
use RuntimeException;
use WP_Term;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * It can stop and go on at any time: what is left are the articles that are
 * still in the old one.
 */
final class RemoveTermJob extends BackgroundJob {

	public const KEY = 'taxonomy.remove_term';

	private const PORTION = 50;

	/**
	 * What is needed.
	 *
	 * @param Database $database Finds the articles.
	 */
	public function __construct( private readonly Database $database ) {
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
		return __( 'Remove a section or topic', 'pressylo' );
	}

	/**
	 * Moves articles in portions.
	 *
	 * @param array<string, mixed> $arguments "taxonomy", "term_id" and "replacement_id".
	 * @param JobProgress          $progress  Position and time.
	 */
	public function run( array $arguments, JobProgress $progress ): void {
		$taxonomy = (string) $arguments['taxonomy'];
		$term     = get_term( (int) $arguments['term_id'], $taxonomy );
		if ( ! $term instanceof WP_Term ) {
			$progress->finish();
			return;
		}
		$target = $this->find_target( $taxonomy, (int) $arguments['replacement_id'] );
		wp_defer_term_counting( true );
		try {
			while ( ! $progress->must_pause() ) {
				$article_ids = $this->find_articles( $term->term_taxonomy_id );
				if ( ! $article_ids ) {
					$progress->save_portion(
						function () use ( $term ): array {
							$this->delete( $term );
							return array( array(), 0 );
						}
					);
					$progress->finish();
					Events::send(
						Terms::SECTION === $taxonomy ? 'section_deleted' : 'topic_deleted',
						array(
							Terms::SECTION === $taxonomy ? 'section_id' : 'topic_id' => $term->term_id,
							'slug'           => $term->slug,
							'replacement_id' => $target,
						),
						Actor::for_system()
					);
					return;
				}
				$progress->save_portion(
					function () use ( $article_ids, $term, $taxonomy, $target ): array {
						foreach ( $article_ids as $id ) {
							$this->move( $id, $term->term_id, $target, $taxonomy );
						}
						return array( array(), count( $article_ids ) );
					}
				);
			}
		} finally {
			wp_defer_term_counting( false );
		}
	}

	/**
	 * After the last failed try people can use it again.
	 *
	 * @param array<string, mixed> $arguments What the job is about.
	 */
	public function give_up( array $arguments ): void {
		delete_term_meta( max( 1, (int) $arguments['term_id'] ), Terms::MOVES_TO );
	}

	/**
	 * Where the articles go. When it was deleted meanwhile, a section has a
	 * default one, and a topic is not needed.
	 *
	 * @param string $taxonomy       Kind.
	 * @param int    $replacement_id The chosen one.
	 */
	private function find_target( string $taxonomy, int $replacement_id ): int {
		if ( $replacement_id && term_exists( $replacement_id, $taxonomy ) ) {
			return $replacement_id;
		}
		return Terms::SECTION === $taxonomy ? (int) get_option( 'default_category' ) : 0;
	}

	/**
	 * Some articles that are still in it.
	 *
	 * @param int $term_taxonomy_id Its number in the table of WordPress.
	 * @return list<int>
	 */
	private function find_articles( int $term_taxonomy_id ): array {
		global $wpdb;
		return array_map( intval( ... ), array_column( $this->database->select_rows( 'SELECT object_id FROM %i WHERE term_taxonomy_id = %d LIMIT %d', array( $wpdb->term_relationships, $term_taxonomy_id, self::PORTION ) ), 'object_id' ) );
	}

	/**
	 * Moves one article.
	 *
	 * @param int    $article_id The article.
	 * @param int    $from       Old term.
	 * @param int    $to         New term, or 0.
	 * @param string $taxonomy   Kind.
	 * @throws RuntimeException When WordPress refuses it. Otherwise the job would never end.
	 */
	private function move( int $article_id, int $from, int $to, string $taxonomy ): void {
		$is_added   = 0 === $to || ! is_wp_error( wp_set_object_terms( $article_id, $to, $taxonomy, true ) );
		if ( $is_added && $to && Terms::SECTION === $taxonomy ) {
			// The new one is also the main one. Else another section of the article would get its place.
			$this->database->execute( 'UPDATE %i SET main_section_id = %d WHERE id = %d AND main_section_id = %d', array( $this->database->get_table( 'article_details' ), $to, $article_id, $from ) );
		}
		$is_removed = $is_added && true === wp_remove_object_terms( $article_id, $from, $taxonomy );
		if ( ! $is_removed ) {
			throw new RuntimeException( esc_html( "Article {$article_id} was not moved." ) );
		}
	}

	/**
	 * Deletes the empty term. Those below it move up.
	 *
	 * @param WP_Term $term It.
	 * @throws RuntimeException When WordPress refuses it.
	 */
	private function delete( WP_Term $term ): void {
		if ( true !== wp_delete_term( $term->term_id, Terms::SECTION === $term->taxonomy ? Terms::SECTION : Terms::TOPIC ) ) {
			throw new RuntimeException( esc_html( "Term {$term->term_id} was not deleted." ) );
		}
	}
}
