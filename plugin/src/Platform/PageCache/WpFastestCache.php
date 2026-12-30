<?php
/**
 * WP Fastest Cache.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\PageCache;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * It listens to actions. Checked with its source code of December 2026.
 */
final class WpFastestCache extends FilePageCache {

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'wp_fastest_cache';
	}

	/**
	 * Name of the plugin.
	 */
	public function get_label(): string {
		return 'WP Fastest Cache';
	}

	/**
	 * Whether the plugin keeps pages now.
	 */
	public function is_active(): bool {
		$settings = class_exists( 'WpFastestCache', false ) ? json_decode( (string) get_option( 'WpFastestCache', '' ), true ) : null;
		return is_array( $settings ) && ! empty( $settings['wpFastestCacheStatus'] );
	}

	/**
	 * Functions that are needed.
	 *
	 * @return list<string>
	 */
	protected function get_functions(): array {
		return array( 'wpfc_clear_all_cache' );
	}

	/**
	 * It does not look at DONOTCACHEPAGE on normal pages.
	 */
	public function keep_private(): void {
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- An action of the plugin.
		do_action( 'wpfc_exclude_current_page' );
	}

	/**
	 * Clears one page.
	 *
	 * @param string $address Full address.
	 */
	protected function clear_address( string $address ): void {
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- An action of the plugin.
		do_action( 'wpfc_clear_cache_by_url', $address );
	}

	/**
	 * Clears everything.
	 */
	public function clear_all(): void {
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- An action of the plugin.
		do_action( 'wpfc_clear_all_cache' );
	}
}
