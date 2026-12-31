<?php
/**
 * Only on the test site with very many articles: writes down the queries of a
 * page when the test asks for it.
 *
 * @package Pressylo
 */

// phpcs:disable -- Only in tests.
if ( isset( $_SERVER['HTTP_X_NOTE_QUERIES'] ) ) {
	define( 'SAVEQUERIES', true );
	add_action(
		'shutdown',
		static function (): void {
			file_put_contents( ABSPATH . 'queries.json', json_encode( array( 'memory' => memory_get_peak_usage(), 'queries' => array_map( static fn( array $query ): array => array_slice( $query, 0, 3 ), $GLOBALS['wpdb']->queries ) ) ) );
		},
		PHP_INT_MAX
	);
}
