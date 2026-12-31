<?php
/**
 * How many topics help readers.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Taxonomy;

use Pressylo\Platform\Data\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A topic with one or two articles is no page for search engines.
 */
final class TopicNumbers {

	/**
	 * What is needed.
	 *
	 * @param Database $database Counts.
	 */
	public function __construct( private readonly Database $database ) {
	}

	/**
	 * Counts them.
	 *
	 * @return array{all_count: int, empty_count: int, small_count: int}
	 */
	public function count(): array {
		global $wpdb;
		$row = $this->database->select_row( 'SELECT COUNT(*) AS all_count, COALESCE( SUM( count = 0 ), 0 ) AS empty_count, COALESCE( SUM( count IN ( 1, 2 ) ), 0 ) AS small_count FROM %i WHERE taxonomy = %s', array( $wpdb->term_taxonomy, Terms::TOPIC ) ) ?? array();
		return array(
			'all_count'   => (int) ( $row['all_count'] ?? 0 ),
			'empty_count' => (int) ( $row['empty_count'] ?? 0 ),
			'small_count' => (int) ( $row['small_count'] ?? 0 ),
		);
	}
}
