<?php
/**
 * Tells public addresses from private ones.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Http;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Without this, somebody could type an internal address as a webhook and let
 * our server read the network of the hosting company. Knows nothing about
 * WordPress.
 */
final class AddressGuard {

	/**
	 * Ranges that are not on the public internet.
	 */
	private const PRIVATE_RANGES = array(
		'0.0.0.0/8',
		'10.0.0.0/8',
		'100.64.0.0/10',
		'127.0.0.0/8',
		'169.254.0.0/16',
		'172.16.0.0/12',
		'192.0.0.0/24',
		'192.0.2.0/24',
		'192.88.99.0/24',
		'192.168.0.0/16',
		'198.18.0.0/15',
		'198.51.100.0/24',
		'203.0.113.0/24',
		'224.0.0.0/3',
		// Inside of the public range 2000::/3: tunnels, tests and examples, which can hide an address from above.
		'2001::/23',
		'2001:db8::/32',
		'2002::/16',
		'3fff::/20',
	);

	/**
	 * Never a normal server, also not in the own network: this computer
	 * itself without a name, many at once, and the places where cloud
	 * companies give out passwords of a server.
	 */
	private const FORBIDDEN_RANGES = array(
		'0.0.0.0/8',
		'169.254.0.0/16',
		'100.100.100.200/32',
		'192.0.0.0/24',
		'224.0.0.0/3',
		'::/128',
		'fe80::/10',
		'fd00:ec2::/32',
		'ff00::/8',
		// IPv4 addresses inside of IPv6 would get around the list.
		'::ffff:0:0/96',
		'64:ff9b::/96',
		'2002::/16',
	);

	/**
	 * Whether a server of the publication can have this address, in its own
	 * network or on the internet.
	 *
	 * @param string $address IPv4 or IPv6.
	 */
	public static function is_reachable( string $address ): bool {
		$bytes = false !== filter_var( $address, FILTER_VALIDATE_IP ) ? inet_pton( $address ) : false;
		return false !== $bytes && ! self::is_in_one_of( $bytes, self::FORBIDDEN_RANGES );
	}

	/**
	 * Whether an address is on the public internet.
	 *
	 * @param string $address IPv4 or IPv6.
	 */
	public static function is_public( string $address ): bool {
		$bytes = false !== filter_var( $address, FILTER_VALIDATE_IP ) ? inet_pton( $address ) : false;
		// Everything outside of 2000::/3 has a special meaning.
		if ( false === $bytes || ( 16 === strlen( $bytes ) && ! self::is_inside( $bytes, '2000::/3' ) ) ) {
			return false;
		}
		return ! self::is_in_one_of( $bytes, self::PRIVATE_RANGES );
	}

	/**
	 * Whether an address is one of a list that a person has written.
	 *
	 * @param string       $address IPv4 or IPv6.
	 * @param list<string> $allowed Addresses and ranges such as "203.0.113.0/24".
	 */
	public static function is_listed( string $address, array $allowed ): bool {
		$bytes = false !== filter_var( $address, FILTER_VALIDATE_IP ) ? inet_pton( $address ) : false;
		return false !== $bytes && self::is_in_one_of( $bytes, array_map( static fn( string $range ): string => str_contains( $range, '/' ) ? $range : $range . ( str_contains( $range, ':' ) ? '/128' : '/32' ), $allowed ) );
	}

	/**
	 * Whether a person has written a correct address or range.
	 *
	 * @param string $range E.g. "203.0.113.7" or "203.0.113.0/24".
	 */
	public static function is_range( string $range ): bool {
		list( $address, $bits ) = array_pad( explode( '/', $range, 2 ), 2, null );
		$most                   = str_contains( (string) $address, ':' ) ? 128 : 32;
		return false !== filter_var( $address, FILTER_VALIDATE_IP ) && ( null === $bits || ( ctype_digit( $bits ) && (int) $bits > 0 && (int) $bits <= $most ) );
	}

	/**
	 * Whether an address belongs to one of some ranges.
	 *
	 * @param string       $bytes  Address as bytes.
	 * @param list<string> $ranges Ranges.
	 */
	private static function is_in_one_of( string $bytes, array $ranges ): bool {
		foreach ( $ranges as $range ) {
			if ( self::is_inside( $bytes, $range ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Whether an address belongs to a range.
	 *
	 * @param string $bytes Address as bytes.
	 * @param string $range For example "10.0.0.0/8".
	 */
	private static function is_inside( string $bytes, string $range ): bool {
		list( $start, $bits ) = explode( '/', $range );
		$start_bytes          = (string) inet_pton( $start );
		if ( strlen( $start_bytes ) !== strlen( $bytes ) ) {
			return false;
		}
		$whole_bytes = intdiv( (int) $bits, 8 );
		$rest_bits   = (int) $bits % 8;
		if ( substr( $bytes, 0, $whole_bytes ) !== substr( $start_bytes, 0, $whole_bytes ) ) {
			return false;
		}
		$mask = 0 === $rest_bits ? 0 : ( 0xFF << ( 8 - $rest_bits ) ) & 0xFF;
		return 0 === $mask || ( ord( $bytes[ $whole_bytes ] ) & $mask ) === ( ord( $start_bytes[ $whole_bytes ] ) & $mask );
	}
}
