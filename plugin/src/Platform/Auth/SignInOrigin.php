<?php
/**
 * Requests from our own pages only.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Auth;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Without this, another website could sign a visitor in to an account of the
 * attacker. WordPress itself lets every website call its REST routes.
 */
final class SignInOrigin {

	/**
	 * Address of this website without path.
	 */
	public static function get(): string {
		$parts = wp_parse_url( home_url() );
		$port  = isset( $parts['port'] ) ? ":{$parts['port']}" : '';
		return strtolower( ( $parts['scheme'] ?? 'https' ) . '://' . ( $parts['host'] ?? '' ) ) . $port;
	}

	/**
	 * Whether the browser says that the request comes from here. All browsers
	 * send "Origin" with a POST request.
	 *
	 * @param string $origin Header of the request.
	 */
	public static function is_own( string $origin ): bool {
		return '' === $origin || strtolower( $origin ) === self::get();
	}
}
