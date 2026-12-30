<?php
/**
 * WP-Optimize.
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
final class WpOptimize extends FilePageCache {

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'wp_optimize';
	}

	/**
	 * Name of the plugin.
	 */
	public function get_label(): string {
		return 'WP-Optimize';
	}

	/**
	 * Whether the plugin keeps pages now.
	 */
	public function is_active(): bool {
		$get    = 'WPO_Page_Cache::instance';
		$plugin = is_callable( $get ) ? $get() : null;
		return is_object( $plugin ) && method_exists( $plugin, 'is_enabled' ) && $plugin->is_enabled();
	}

	/**
	 * Functions that are needed.
	 *
	 * @return list<string>
	 */
	protected function get_functions(): array {
		return array( 'WPO_Page_Cache::delete_cache_by_url', 'wpo_cache_flush' );
	}

	/**
	 * Clears one page.
	 *
	 * @param string $address Full address.
	 */
	protected function clear_address( string $address ): void {
		self::call( 'WPO_Page_Cache::delete_cache_by_url', $address );
	}

	/**
	 * Clears everything.
	 */
	public function clear_all(): void {
		self::call( 'wpo_cache_flush' );
	}
}
