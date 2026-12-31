<?php
/**
 * Switches on the cache of a cache plugin, as its owner would do on its page.
 *
 * wp eval-file turn-on-cache.php <plugin>
 *
 * @package Pressylo
 */

// phpcs:disable -- Only in tests, with functions of other plugins.
$plugin = $args[0];
if ( 'wp-super-cache' === $plugin ) {
	wpsupercache_activate();
	wp_cache_enable();
	wp_super_cache_enable();
} elseif ( 'wp-optimize' === $plugin ) {
	$result = WPO_Page_Cache::instance()->enable( true );
	if ( is_wp_error( $result ) ) {
		WP_CLI::error( $result->get_error_message() );
	}
} elseif ( 'wp-fastest-cache' === $plugin ) {
	update_option( 'WpFastestCache', wp_json_encode( array( 'wpFastestCacheStatus' => 'on', 'wpFastestCacheLanguage' => 'eng' ) ) );
}
