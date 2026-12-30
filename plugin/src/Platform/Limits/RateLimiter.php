<?php
/**
 * Stops somebody who asks too often.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Limits;

use Pressylo\Platform\Data\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Counts in the object cache when there is a lasting one, else in a table.
 * Used for sign-in, public forms, programs and costly work, not for each request.
 */
final class RateLimiter {

	private const CACHE_GROUP = 'pressylo_rate_limits';

	/**
	 * Calls of one program in a minute, over all actions and files.
	 */
	public const API_CALLS_PER_MINUTE = 300;

	/**
	 * The database.
	 *
	 * @param Database $database The database.
	 */
	public function __construct( private readonly Database $database ) {
	}

	/**
	 * Counts one try.
	 *
	 * @param string $bucket  What is counted for whom, e.g. "sign_in:203.0.113.7". Stored only as a sum.
	 * @param int    $limit   Tries that are allowed.
	 * @param int    $seconds In how many seconds.
	 * @return int 0 when it is allowed, else seconds to wait.
	 */
	public function count( string $bucket, int $limit, int $seconds ): int {
		$window    = intdiv( time(), $seconds );
		$resets_at = ( $window + 1 ) * $seconds;
		$hash      = self::create_hash( $bucket, $seconds );
		$tries     = wp_using_ext_object_cache() ? $this->count_in_cache( $hash, $seconds ) : $this->count_in_table( $hash, $resets_at );
		return $tries > $limit ? max( 1, $resets_at - time() ) : 0;
	}

	/**
	 * The connection, for counting tries. One home with IPv6 has more addresses
	 * than anybody can count, so all of them are one connection.
	 *
	 * @param string $address Internet address.
	 */
	public static function get_connection( string $address ): string {
		$bytes = filter_var( $address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ? (string) inet_pton( $address ) : '';
		if ( '' === $bytes ) {
			return $address;
		}
		if ( str_starts_with( $bytes, str_repeat( "\0", 10 ) . "\xff\xff" ) ) {
			// An IPv4 address that is written as IPv6.
			return (string) inet_ntop( substr( $bytes, 12 ) );
		}
		return inet_ntop( substr( $bytes, 0, 8 ) . str_repeat( "\0", 8 ) ) . '/64';
	}

	/**
	 * Forgets the calls of the running time window.
	 *
	 * @param string $bucket  What was counted.
	 * @param int    $seconds Length of the window.
	 */
	public function reset( string $bucket, int $seconds ): void {
		$hash = self::create_hash( $bucket, $seconds );
		if ( wp_using_ext_object_cache() ) {
			wp_cache_delete( $hash, self::CACHE_GROUP );
			return;
		}
		$this->database->execute( 'DELETE FROM %i WHERE bucket_hash = %s', array( $this->database->get_table( 'rate_limits' ), $hash ) );
	}

	/**
	 * Takes one call back, because it was a right one.
	 *
	 * @param string $bucket  What was counted.
	 * @param int    $seconds Length of the window.
	 */
	public function take_back( string $bucket, int $seconds ): void {
		$hash = self::create_hash( $bucket, $seconds );
		if ( wp_using_ext_object_cache() ) {
			wp_cache_decr( $hash, 1, self::CACHE_GROUP );
			return;
		}
		$this->database->execute( 'UPDATE %i SET hit_count = hit_count - 1 WHERE bucket_hash = %s AND hit_count > 0', array( $this->database->get_table( 'rate_limits' ), $hash ) );
	}

	/**
	 * Name of a counter. The key keeps addresses and names out of the table.
	 *
	 * @param string $bucket  What is counted.
	 * @param int    $seconds Length of the window.
	 */
	private static function create_hash( string $bucket, int $seconds ): string {
		return hash_hmac( 'sha256', "{$bucket}|{$seconds}|" . intdiv( time(), $seconds ), wp_salt() );
	}

	/**
	 * Removes counters that are over.
	 */
	public function delete_old(): void {
		$this->database->execute( 'DELETE FROM %i WHERE resets_at < %s', array( $this->database->get_table( 'rate_limits' ), gmdate( 'Y-m-d H:i:s' ) ) );
	}

	/**
	 * Counts in the object cache.
	 *
	 * @param string $hash    Name of the counter.
	 * @param int    $seconds How long it lives.
	 */
	private function count_in_cache( string $hash, int $seconds ): int {
		wp_cache_add( $hash, 0, self::CACHE_GROUP, $seconds );
		$tries = wp_cache_incr( $hash, 1, self::CACHE_GROUP );
		return is_int( $tries ) ? $tries : 1;
	}

	/**
	 * Counts in the table, in one step, so simultaneous tries are all counted.
	 *
	 * @param string $hash      Name of the counter.
	 * @param int    $resets_at When it is over.
	 */
	private function count_in_table( string $hash, int $resets_at ): int {
		$table = $this->database->get_table( 'rate_limits' );
		$add   = function () use ( $table, $hash, $resets_at ): void {
			$this->database->execute( 'INSERT INTO %i (bucket_hash, hit_count, resets_at) VALUES (%s, 1, %s) ON DUPLICATE KEY UPDATE hit_count = hit_count + 1', array( $table, $hash, gmdate( 'Y-m-d H:i:s', $resets_at ) ) );
		};
		$add();
		// A wrong password undoes the transaction. The try must stay counted.
		$this->database->after_rollback( $add );
		return (int) $this->database->select_value( 'SELECT hit_count FROM %i WHERE bucket_hash = %s', array( $table, $hash ) );
	}
}
