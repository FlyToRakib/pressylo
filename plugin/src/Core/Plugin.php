<?php
/**
 * Starts Pressylo.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The one entry of the plugin. Modules are added in Phase 1.
 */
final class Plugin {

	/**
	 * Whether Pressylo has started.
	 *
	 * @var bool
	 */
	private static bool $has_started = false;

	/**
	 * Starts once, however often it is called.
	 */
	public static function start(): void {
		if ( self::$has_started ) {
			return;
		}
		self::$has_started = true;

		add_action( 'plugins_loaded', array( self::class, 'announce' ) );
	}

	/**
	 * Tells other plugins that Pressylo can be used.
	 */
	public static function announce(): void {
		/**
		 * Fires when Pressylo is ready.
		 *
		 * @since 0.1.0
		 */
		do_action( 'pressylo_loaded' );
	}
}
