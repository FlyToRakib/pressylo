<?php
/**
 * The list of failures that OpenSSL keeps.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Crypto;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * OpenSSL remembers each failure until somebody reads it. Refusing a wrong
 * key is normal for us, so the list is emptied. Else the next plugin that
 * asks for "the last error" gets ours.
 */
final class OpenSslErrors {

	/**
	 * Empties the list.
	 *
	 * @return void
	 */
	public static function clear(): void {
		while ( false !== openssl_error_string() ) {
			continue;
		}
	}
}
