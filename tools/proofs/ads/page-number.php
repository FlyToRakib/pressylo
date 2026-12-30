<?php
/**
 * Gives every page that WordPress makes a number. The same number twice means
 * that the page came from a cache.
 *
 * @package Pressylo
 */

add_action(
	'wp_footer',
	static function (): void {
		printf( '<i hidden id="page-number">%s</i>', esc_html( bin2hex( random_bytes( 6 ) ) ) );
	}
);
