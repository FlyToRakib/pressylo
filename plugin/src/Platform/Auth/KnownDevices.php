<?php
/**
 * Browsers that a person has used before.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Auth;

use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Events\Events;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each browser gets a random name in a cookie. The account keeps only
 * fingerprints of these names.
 */
final class KnownDevices {

	private const COOKIE   = 'pressylo_device';
	private const META_KEY = 'pressylo_known_devices';
	private const MOST     = 20;

	/**
	 * After every sign-in, also the one of WordPress.
	 *
	 * @param int $user_id Who signed in.
	 */
	public static function remember( int $user_id ): void {
		$name = isset( $_COOKIE[ self::COOKIE ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ self::COOKIE ] ) ) : '';
		if ( 1 !== preg_match( '/^[a-f0-9]{32}$/D', $name ) ) {
			$name = bin2hex( random_bytes( 16 ) );
		}
		$stored = get_user_meta( $user_id, self::META_KEY, true );
		$known  = is_array( $stored ) ? $stored : array();
		$hash   = hash( 'sha256', "{$user_id}:{$name}" );
		if ( in_array( $hash, $known, true ) ) {
			return;
		}
		update_user_meta( $user_id, self::META_KEY, array_slice( array( $hash, ...$known ), 0, self::MOST ) );
		if ( ! headers_sent() ) {
			setcookie(
				self::COOKIE,
				$name,
				array(
					'expires'  => time() + YEAR_IN_SECONDS,
					'path'     => defined( 'COOKIEPATH' ) && '' !== constant( 'COOKIEPATH' ) ? constant( 'COOKIEPATH' ) : '/',
					'domain'   => (string) COOKIE_DOMAIN,
					'secure'   => is_ssl(),
					'httponly' => true,
					'samesite' => 'Lax',
				)
			);
			$_COOKIE[ self::COOKIE ] = $name;
		}
		// With the first device there is nothing to compare.
		if ( $known ) {
			// phpcs:ignore WordPressVIPMinimum.Variables.RestrictedVariables.cache_constraints___SERVER__HTTP_USER_AGENT__ -- Never cached.
			$browser = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
			Events::send(
				'account_device_added',
				array(
					'user_id' => $user_id,
					'device'  => self::describe( $browser ),
				),
				Actor::for_visitor()
			);
		}
	}

	/**
	 * Browser and system in a few words.
	 *
	 * @param string $browser What the browser says about itself.
	 */
	public static function describe( string $browser ): string {
		$find = static function ( array $signs ) use ( $browser ): string {
			foreach ( $signs as $sign => $name ) {
				if ( str_contains( $browser, $sign ) ) {
					return $name;
				}
			}
			return '';
		};
		// The first that fits counts: Edge also says "Chrome", and Chrome says "Safari".
		$program = $find(
			array(
				'Edg'            => 'Edge',
				'OPR'            => 'Opera',
				'SamsungBrowser' => 'Samsung Internet',
				'Firefox'        => 'Firefox',
				'FxiOS'          => 'Firefox',
				'CriOS'          => 'Chrome',
				'Chrome'         => 'Chrome',
				'Safari'         => 'Safari',
			)
		);
		$system  = $find(
			array(
				'iPhone'  => 'iPhone',
				'iPad'    => 'iPad',
				'Android' => 'Android',
				'Windows' => 'Windows',
				'Mac OS'  => 'macOS',
				'CrOS'    => 'ChromeOS',
				'Linux'   => 'Linux',
			)
		);
		if ( '' === $program || '' === $system ) {
			return '' === $program . $system ? __( 'unknown device', 'pressylo' ) : $program . $system;
		}
		/* translators: 1: browser, 2: system, e.g. "Firefox on Windows". */
		return sprintf( __( '%1$s on %2$s', 'pressylo' ), $program, $system );
	}
}
