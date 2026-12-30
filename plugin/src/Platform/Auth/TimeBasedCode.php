<?php
/**
 * Codes of an authenticator app.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Auth;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * RFC 6238 with SHA-1, six digits and 30 seconds: what every app understands.
 */
final class TimeBasedCode {

	private const SECONDS  = 30;
	private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

	/**
	 * A new secret of 160 bits.
	 *
	 * @return string In the form that apps want (RFC 4648, base 32).
	 */
	public static function create_secret(): string {
		$secret = '';
		foreach ( str_split( random_bytes( 32 ) ) as $byte ) {
			$secret .= self::ALPHABET[ ord( $byte ) & 31 ];
		}
		return $secret;
	}

	/**
	 * Address that an app reads from a QR code.
	 *
	 * @param string $secret  The secret.
	 * @param string $account Name of the account.
	 * @param string $issuer  Name of the newspaper.
	 */
	public static function create_address( string $secret, string $account, string $issuer ): string {
		return 'otpauth://totp/' . rawurlencode( "{$issuer}:{$account}" ) . '?secret=' . $secret . '&issuer=' . rawurlencode( $issuer );
	}

	/**
	 * Which step of time a code belongs to. One step before and after now is
	 * right, too, because clocks differ.
	 *
	 * @param string $secret The secret.
	 * @param string $code   What was typed.
	 * @param int    $now    Time in seconds.
	 * @return int|null Null when the code is wrong.
	 */
	public static function find_step( string $secret, string $code, int $now ): ?int {
		$found = null;
		$step  = intdiv( $now, self::SECONDS );
		foreach ( array( $step - 1, $step, $step + 1 ) as $candidate ) {
			if ( hash_equals( self::create_code( $secret, $candidate ), $code ) ) {
				$found = $candidate;
			}
		}
		return $found;
	}

	/**
	 * The code of one step (RFC 4226).
	 *
	 * @param string $secret The secret.
	 * @param int    $step   Step of time.
	 */
	public static function create_code( string $secret, int $step ): string {
		$hash   = hash_hmac( 'sha1', pack( 'J', $step ), self::decode_secret( $secret ), true );
		$offset = ord( $hash[19] ) & 15;
		$number = 0;
		foreach ( str_split( substr( $hash, $offset, 4 ) ) as $byte ) {
			$number = ( $number << 8 ) | ord( $byte );
		}
		return str_pad( (string) ( ( $number & 0x7FFFFFFF ) % 1000000 ), 6, '0', STR_PAD_LEFT );
	}

	/**
	 * Base 32 to bytes.
	 *
	 * @param string $secret The secret.
	 */
	private static function decode_secret( string $secret ): string {
		$bits = '';
		foreach ( str_split( $secret ) as $letter ) {
			$bits .= str_pad( decbin( (int) strpos( self::ALPHABET, $letter ) ), 5, '0', STR_PAD_LEFT );
		}
		$bytes = '';
		foreach ( str_split( $bits, 8 ) as $part ) {
			$bytes .= 8 === strlen( $part ) ? chr( (int) bindec( $part ) ) : '';
		}
		return $bytes;
	}
}
