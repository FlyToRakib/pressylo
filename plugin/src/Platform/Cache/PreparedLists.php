<?php
/**
 * Lists that are ready before a reader asks.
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
 * When a list is too old, only one request makes it again. All others get the
 * last version meanwhile, so many readers at the same moment do no harm. Who
 * reads a list must check each article again, because it may be an old version.
 */
final class PreparedLists {

	private const START = 'pressylo_list_';

	/**
	 * When something changed for the last time, in seconds.
	 */
	private const CHANGED_AT = 'pressylo_lists_changed_at';

	/**
	 * How long an old version may still be used.
	 */
	private const RESERVE = 10 * MINUTE_IN_SECONDS;

	/**
	 * After this time another request may try.
	 */
	private const LOCK_SECONDS = 10;

	/**
	 * Lists of this request.
	 *
	 * @var array<string, array<array-key, mixed>>
	 */
	private array $known = array();

	/**
	 * What is needed.
	 *
	 * @param Database $database For the lock on websites without a lasting cache.
	 */
	public function __construct( private readonly Database $database ) {
	}

	/**
	 * A list.
	 *
	 * @param string                              $name    Its name, with everything that makes it different.
	 * @param int                                 $seconds How long it is fresh.
	 * @param callable(): array<array-key, mixed> $make    Makes it.
	 * @return array<array-key, mixed>
	 */
	public function get( string $name, int $seconds, callable $make ): array {
		if ( isset( $this->known[ $name ] ) ) {
			return $this->known[ $name ];
		}
		$key    = self::START . md5( $name );
		$stored = get_transient( $key );
		$is_old = ! is_array( $stored ) || ! is_array( $stored['list'] ?? null );
		if ( ! $is_old && $stored['fresh_until'] > time() && $stored['made_at'] > (float) get_option( self::CHANGED_AT, 0 ) ) {
			$this->known[ $name ] = $stored['list'];
			return $stored['list'];
		}
		if ( ! $is_old && ! $this->lock( $key ) ) {
			return $stored['list'];
		}
		$made_at = microtime( true );
		$list    = $make();
		// Different times, so not everything is made again together.
		$seconds += random_int( 0, (int) ceil( $seconds / 10 ) );
		set_transient(
			$key,
			array(
				'list'        => $list,
				'made_at'     => $made_at,
				'fresh_until' => time() + $seconds,
			),
			$seconds + self::RESERVE
		);
		$this->unlock( $key );
		$this->known[ $name ] = $list;
		return $list;
	}

	/**
	 * Something was published, changed or taken away.
	 */
	public function mark_as_old(): void {
		$this->database->after_commit(
			function (): void {
				$this->known = array();
				update_option( self::CHANGED_AT, (string) microtime( true ), true );
			}
		);
	}

	/**
	 * Lets the next one make it.
	 *
	 * @param string $key Key of the list.
	 */
	private function unlock( string $key ): void {
		if ( wp_using_ext_object_cache() ) {
			wp_cache_delete( "{$key}_lock", 'pressylo' );
			return;
		}
		global $wpdb;
		$this->database->execute( 'DELETE FROM %i WHERE option_name = %s', array( $wpdb->options, "{$key}_lock" ) );
	}

	/**
	 * Whether this request may make the list.
	 *
	 * @param string $key Key of the list.
	 */
	private function lock( string $key ): bool {
		if ( wp_using_ext_object_cache() ) {
			return wp_cache_add( "{$key}_lock", 1, 'pressylo', self::LOCK_SECONDS );
		}
		global $wpdb;
		$name = "{$key}_lock";
		$now  = time();
		if ( 1 === $this->database->execute( "INSERT IGNORE INTO %i ( option_name, option_value, autoload ) VALUES ( %s, %s, 'off' )", array( $wpdb->options, $name, (string) $now ) ) ) {
			return true;
		}
		return 1 === $this->database->execute( 'UPDATE %i SET option_value = %s WHERE option_name = %s AND option_value < %s', array( $wpdb->options, (string) $now, $name, (string) ( $now - self::LOCK_SECONDS ) ) );
	}
}
