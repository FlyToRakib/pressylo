<?php
/**
 * Codes for a lost phone.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Auth;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Ten codes to print. Without letters that look alike.
 */
final class RecoveryCodes {

	private const ALPHABET = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
	private const COUNT    = 10;

	/**
	 * New codes.
	 *
	 * @return list<string>
	 */
	public static function create(): array {
		return array_map( static fn(): string => self::create_code( 10 ), range( 1, self::COUNT ) );
	}

	/**
	 * A code that people can read and type, e.g. "7KQ2M-X94TB".
	 *
	 * @param int $length Letters and digits. Each has 5 bits.
	 */
	public static function create_code( int $length ): string {
		$code = '';
		foreach ( str_split( random_bytes( max( 1, $length ) ) ) as $byte ) {
			$code .= self::ALPHABET[ ord( $byte ) & 31 ];
		}
		return implode( '-', str_split( $code, 5 ) );
	}

	/**
	 * The same code without spaces, lines and small letters.
	 *
	 * @param string $code As typed.
	 */
	public static function normalize( string $code ): string {
		return (string) preg_replace( '/[^0-9A-Z]/', '', strtoupper( $code ) );
	}
}
