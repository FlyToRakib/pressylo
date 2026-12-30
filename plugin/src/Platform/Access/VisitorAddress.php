<?php
/**
 * Internet address of a visitor.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Access;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Headers such as X-Forwarded-For can be invented by anyone, so only the
 * connection counts. Behind Cloudflare the connection is Cloudflare's own, for
 * all visitors the same. Then, and only then, its header names the visitor.
 */
final class VisitorAddress {

	/**
	 * Networks of Cloudflare, from cloudflare.com/ips.
	 */
	private const CLOUDFLARE = array(
		'173.245.48.0/20',
		'103.21.244.0/22',
		'103.22.200.0/22',
		'103.31.4.0/22',
		'141.101.64.0/18',
		'108.162.192.0/18',
		'190.93.240.0/20',
		'188.114.96.0/20',
		'197.234.240.0/22',
		'198.41.128.0/17',
		'162.158.0.0/15',
		'104.16.0.0/13',
		'104.24.0.0/14',
		'172.64.0.0/13',
		'131.0.72.0/22',
		'2400:cb00::/32',
		'2606:4700::/32',
		'2803:f800::/32',
		'2405:b500::/32',
		'2405:8100::/32',
		'2a06:98c0::/29',
		'2c0f:f248::/32',
	);

	/**
	 * The address, or empty when the server does not know it.
	 */
	public static function read(): string {
		$connection = self::read_field( 'REMOTE_ADDR' );
		$visitor    = isset( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ? self::read_field( 'HTTP_CF_CONNECTING_IP' ) : '';
		return '' !== $visitor && self::is_cloudflare( $connection ) ? $visitor : $connection;
	}

	/**
	 * Whether an address belongs to Cloudflare.
	 *
	 * @param string $address Internet address.
	 */
	private static function is_cloudflare( string $address ): bool {
		$bytes = '' === $address ? '' : (string) inet_pton( $address );
		foreach ( self::CLOUDFLARE as $network ) {
			list( $start, $length ) = explode( '/', $network );
			$first                  = (string) inet_pton( $start );
			if ( strlen( $first ) !== strlen( $bytes ) ) {
				continue;
			}
			$whole = intdiv( (int) $length, 8 );
			$mask  = 0xff << ( 8 - (int) $length % 8 ) & 0xff;
			if ( substr( $first, 0, $whole ) === substr( $bytes, 0, $whole ) && ( ord( $first[ $whole ] ) & $mask ) === ( ord( $bytes[ $whole ] ) & $mask ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * An address from the server, or empty.
	 *
	 * @param string $name Its name.
	 */
	private static function read_field( string $name ): string {
		$address = isset( $_SERVER[ $name ] ) && is_string( $_SERVER[ $name ] ) ? filter_var( sanitize_text_field( wp_unslash( $_SERVER[ $name ] ) ), FILTER_VALIDATE_IP ) : false;
		return is_string( $address ) ? $address : '';
	}
}
