<?php
/**
 * The few functions of WP-CLI that we use, for the static check only.
 *
 * @package Pressylo
 */

/**
 * Commands of WordPress.
 */
class WP_CLI {
	/**
	 * @param string          $name     Name.
	 * @param callable|object|class-string $command  Its class.
	 */
	public static function add_command( string $name, $command ): bool {}

	public static function line( string $text = '' ): void {}

	public static function success( string $text ): void {}

	public static function error( string $text ): never {}
}
