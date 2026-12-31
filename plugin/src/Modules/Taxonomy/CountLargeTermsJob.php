<?php
/**
 * Counts the articles of large sections and topics.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Taxonomy;

use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Jobs\BackgroundJob;
use Pressylo\Platform\Jobs\JobProgress;
use Pressylo\Platform\Jobs\JobRunner;
use WP_Taxonomy;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WordPress counts all articles of a section each time one is published. With
 * hundreds of thousands that takes up to a second, so large ones wait for this
 * job. Small ones are right at once.
 */
final class CountLargeTermsJob extends BackgroundJob {

	public const KEY = 'taxonomy.count_large_terms';

	private const LARGE = 10000;

	/**
	 * What is needed.
	 *
	 * @param Database $database Finds large sections and topics.
	 */
	public function __construct( private readonly Database $database ) {
	}

	/**
	 * Lets WordPress ask us when a number changes.
	 *
	 * @param callable(): JobRunner $get_jobs Adds the job. Only made when it is needed.
	 */
	public function start( callable $get_jobs ): void {
		$count = function ( array $ids, WP_Taxonomy $taxonomy ) use ( $get_jobs ): void {
			$ids   = array_values( array_map( 'intval', $ids ) );
			$large = $this->find_large( $ids );
			$small = array_values( array_diff( $ids, $large ) );
			if ( $small ) {
				_update_post_term_count( $small, $taxonomy );
			}
			if ( $large ) {
				$get_jobs()->add_once( self::KEY );
			}
		};
		foreach ( array( Terms::SECTION, Terms::TOPIC ) as $taxonomy ) {
			add_filter( "register_{$taxonomy}_taxonomy_args", static fn( array $settings ): array => array( 'update_count_callback' => $count ) + $settings );
			// After an update of the tables the modules start later than WordPress makes these two.
			$existing = get_taxonomy( $taxonomy );
			if ( $existing ) {
				$existing->update_count_callback = $count;
			}
		}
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
		return __( 'Count the articles of large sections', 'pressylo' );
	}

	/**
	 * Counts one after the other.
	 *
	 * @param array<string, mixed> $arguments Not needed.
	 * @param JobProgress          $progress  Position and time.
	 */
	public function run( array $arguments, JobProgress $progress ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundBeforeLastUsed -- It is about all large ones.
		while ( ! $progress->must_pause() ) {
			$after = (int) ( $progress->get_position()['after_id'] ?? 0 );
			$ids   = array_filter( $this->find_large(), static fn( int $id ): bool => $id > $after );
			if ( ! $ids ) {
				$progress->finish();
				return;
			}
			$id = min( $ids );
			$progress->save_portion(
				static function () use ( $id ): array {
					$term     = get_term_by( 'term_taxonomy_id', $id );
					$taxonomy = $term ? get_taxonomy( $term->taxonomy ) : false;
					if ( $term && $taxonomy ) {
						_update_post_term_count( array( $id ), $taxonomy );
						clean_term_cache( $term->term_id, $term->taxonomy, false );
					}
					return array( array( 'after_id' => $id ), 1 );
				}
			);
		}
	}

	/**
	 * Sections and topics with many articles.
	 *
	 * @param list<int> $among Only look at these. Empty for all.
	 * @return list<int> Their "term_taxonomy_id".
	 */
	private function find_large( array $among = array() ): array {
		global $wpdb;
		$rows = $this->database->select_rows( 'SELECT term_taxonomy_id FROM %i WHERE taxonomy IN (%s, %s) AND count > %d' . ( $among ? ' AND term_taxonomy_id IN (' . Database::list_placeholders( count( $among ) ) . ')' : '' ), array( $wpdb->term_taxonomy, Terms::SECTION, Terms::TOPIC, self::LARGE, ...$among ) );
		return array_map( 'intval', array_column( $rows, 'term_taxonomy_id' ) );
	}
}
