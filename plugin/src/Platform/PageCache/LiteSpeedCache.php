<?php
/**
 * LiteSpeed Cache.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\PageCache;

use Pressylo\Extension\PageCacheProvider;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only its public actions are used. They do nothing when it is switched off.
 */
final class LiteSpeedCache implements PageCacheProvider {

	/**
	 * Our scripts for readers. They count visits and show news as they happen, so
	 * they are never joined or delayed.
	 */
	private const SCRIPTS = array( '/plugins/pressylo/' );

	/**
	 * Keeps our scripts out of its work on scripts.
	 */
	public static function register(): void {
		foreach ( array( 'litespeed_optimize_js_excludes', 'litespeed_optm_js_defer_exc', 'litespeed_optm_gm_js_exc' ) as $filter ) {
			add_filter( $filter, static fn( mixed $scripts ): array => array_merge( is_array( $scripts ) ? $scripts : array(), self::SCRIPTS ) );
		}
	}

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'litespeed_cache';
	}

	/**
	 * Name of the plugin.
	 */
	public function get_label(): string {
		return 'LiteSpeed Cache';
	}

	/**
	 * Whether the plugin is switched on.
	 */
	public function is_active(): bool {
		return defined( 'LSCWP_V' );
	}

	/**
	 * What stops it from working.
	 */
	public function find_problem(): string {
		return defined( 'LITESPEED_ALLOWED' ) ? '' : __( 'LiteSpeed Cache is switched on, but this server is no LiteSpeed server. It can make pictures and scripts smaller, but it cannot keep pages. Use Cloudflare or another cache plugin for that.', 'pressylo' );
	}

	/**
	 * Marks the page that is being made.
	 *
	 * @param list<string> $marks Marks.
	 */
	public function mark_page( array $marks ): void {
		self::tell( 'litespeed_tag_add', $marks );
	}

	/**
	 * How long the page may be kept.
	 *
	 * @param int $seconds Seconds.
	 */
	public function set_lifetime( int $seconds ): void {
		self::tell( 'litespeed_control_set_ttl', $seconds );
	}

	/**
	 * The page is never kept.
	 */
	public function keep_private(): void {
		self::tell( 'litespeed_control_set_nocache', 'pressylo: private page' );
	}

	/**
	 * Clears by mark.
	 *
	 * @param list<string> $marks Marks.
	 */
	public function clear_marks( array $marks ): bool {
		self::tell( 'litespeed_purge', $marks );
		return true;
	}

	/**
	 * Clears single pages.
	 *
	 * @param list<string> $addresses Full addresses.
	 */
	public function clear_addresses( array $addresses ): void {
		foreach ( $addresses as $address ) {
			self::tell( 'litespeed_purge_url', $address );
		}
	}

	/**
	 * Clears everything.
	 */
	public function clear_all(): void {
		self::tell( 'litespeed_purge_all', 'pressylo' );
	}

	/**
	 * Calls one of its actions.
	 *
	 * @param non-empty-string $action Its name.
	 * @param mixed            $value  What it gets.
	 */
	private static function tell( string $action, mixed $value ): void {
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- An action of LiteSpeed Cache.
		do_action( $action, $value );
	}
}
