<?php
/**
 * Keeps values that are costly to find.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Cache;

use Pressylo\Platform\Data\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Uses the object cache of WordPress. Without a lasting one it still helps
 * inside one request. A whole group is cleared by raising its number, because
 * not every cache can delete a group.
 */
final class ObjectCache {

	private const GROUP = 'pressylo';

	/**
	 * The database.
	 *
	 * @param Database $database Tells whether a transaction is open.
	 */
	public function __construct( private readonly Database $database ) {
	}

	/**
	 * A value from the cache, or from its source.
	 *
	 * @template Value
	 * @param string            $group   What it belongs to, e.g. "custom_fields".
	 * @param string            $key     Its name in the group.
	 * @param callable(): Value $load    Finds it.
	 * @param int               $seconds How long it is kept.
	 * @return Value
	 */
	public function get_or_load( string $group, string $key, callable $load, int $seconds = HOUR_IN_SECONDS ): mixed {
		if ( $this->database->is_in_transaction() ) {
			// It may be undone, so it must not be remembered.
			return $load();
		}
		$name  = "{$group}:{$this->get_group_number( $group )}:{$key}";
		$found = false;
		$value = wp_cache_get( $name, self::GROUP, false, $found );
		if ( ! $found ) {
			$value = $load();
			wp_cache_set( $name, $value, self::GROUP, $seconds );
		}
		return $value;
	}

	/**
	 * Forgets everything of a group, when the change is saved.
	 *
	 * @param string $group What was changed.
	 */
	public function clear_group( string $group ): void {
		$this->database->after_commit(
			static function () use ( $group ): void {
				wp_cache_set( "group:{$group}", self::create_number(), self::GROUP );
			}
		);
	}

	/**
	 * Current number of a group.
	 *
	 * @param string $group What it belongs to.
	 */
	private function get_group_number( string $group ): string {
		$number = wp_cache_get( "group:{$group}", self::GROUP );
		if ( ! is_string( $number ) ) {
			$number = self::create_number();
			wp_cache_add( "group:{$group}", $number, self::GROUP );
		}
		return $number;
	}

	/**
	 * A number that was never used before, also after the cache was emptied.
	 */
	private static function create_number(): string {
		return bin2hex( random_bytes( 6 ) );
	}
}
