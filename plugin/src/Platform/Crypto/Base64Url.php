<?php
/**
 * Base64 as browsers write it.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Crypto;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * RFC 4648, section 5: letters that are allowed in addresses, without "=".
 */
final class Base64Url {

	/**
	 * Bytes to text.
	 *
	 * @param string $bytes Binary data.
	 * @return string
	 */
	public static function encode( string $bytes ): string {
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- The web standards require this form.
		return rtrim( strtr( base64_encode( $bytes ), '+/', '-_' ), '=' );
	}

	/**
	 * Text to bytes.
	 *
	 * @param string $text Text.
	 * @return string|null Null when it is not valid.
	 */
	public static function decode( string $text ): ?string {
		if ( 1 !== preg_match( '/^[A-Za-z0-9_-]*$/D', $text ) ) {
			return null;
		}
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- As above.
		$bytes = base64_decode( strtr( $text, '-_', '+/' ), true );
		return false === $bytes ? null : $bytes;
	}
}
