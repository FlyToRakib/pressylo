<?php
/**
 * WP Super Cache.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\PageCache;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Checked with its source code of December 2026.
 */
final class WpSuperCache extends FilePageCache {

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'wp_super_cache';
	}

	/**
	 * Name of the plugin.
	 */
	public function get_label(): string {
		return 'WP Super Cache';
	}

	/**
	 * Whether the plugin keeps pages now.
	 */
	public function is_active(): bool {
		return ! empty( $GLOBALS['cache_enabled'] ) && defined( 'WPCACHEHOME' );
	}

	/**
	 * Functions that are needed.
	 *
	 * @return list<string>
	 */
	protected function get_functions(): array {
		return array( 'wpsc_delete_url_cache', 'wp_cache_clear_cache' );
	}

	/**
	 * Clears one page.
	 *
	 * @param string $address Full address.
	 */
	protected function clear_address( string $address ): void {
		self::call( 'wpsc_delete_url_cache', $address );
	}

	/**
	 * Clears everything.
	 */
	public function clear_all(): void {
		self::call( 'wp_cache_clear_cache' );
	}
}
