<?php
/**
 * Counts the queries of the front page on a server with an object cache.
 *
 * wp eval-file count-queries.php <report.md>
 *
 * @package Pressylo
 */

// phpcs:disable WordPress.WP.AlternativeFunctions -- Measures a test site.
if ( ! wp_using_ext_object_cache() ) {
	WP_CLI::error( 'There is no object cache.' );
}
$most  = 25;
$count = 0;
// The first readers fill the cache.
for ( $run = 0; $run < 3; $run++ ) {
	wp_remote_get(
		home_url( '/' ),
		array(
			'timeout' => 60,
			'headers' => array( 'X-Note-Queries' => '1' ),
		)
	);
	$noted = json_decode( file_get_contents( ABSPATH . 'queries.json' ), true );
	$count = count( $noted['queries'] );
}
$line = sprintf( "\nFront page with an object cache: %d queries, limit %d, %d MB\n", $count, $most, $noted['memory'] / MB_IN_BYTES );
file_put_contents( $args[0], $line, FILE_APPEND );
echo $line; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Text for a terminal.
if ( $count > $most ) {
	foreach ( $noted['queries'] as $query ) {
		WP_CLI::log( substr( (string) preg_replace( '/\s+/', ' ', $query[0] ), 0, 200 ) );
	}
	WP_CLI::error( 'Too many queries.' );
}
