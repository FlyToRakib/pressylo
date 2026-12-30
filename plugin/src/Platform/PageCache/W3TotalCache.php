<?php
/**
 * W3 Total Cache.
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
final class W3TotalCache extends FilePageCache {

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'w3_total_cache';
	}

	/**
	 * Name of the plugin.
	 */
	public function get_label(): string {
		return 'W3 Total Cache';
	}

	/**
	 * Whether the plugin keeps pages now.
	 */
	public function is_active(): bool {
		return defined( 'W3TC' ) && defined( 'WP_CACHE' ) && WP_CACHE;
	}

	/**
	 * Functions that are needed.
	 *
	 * @return list<string>
	 */
	protected function get_functions(): array {
		return array( 'w3tc_flush_url', 'w3tc_flush_all' );
	}

	/**
	 * Clears one page.
	 *
	 * @param string $address Full address.
	 */
	protected function clear_address( string $address ): void {
		self::call( 'w3tc_flush_url', $address );
	}

	/**
	 * Clears everything.
	 */
	public function clear_all(): void {
		self::call( 'w3tc_flush_all' );
	}
}
