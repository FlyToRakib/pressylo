<?php
/**
 * An app that wants to connect.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Mcp;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What an app says about itself. Only its addresses are checked.
 */
final readonly class AiApp {

	/**
	 * Schemes that a browser would run or open as a file.
	 */
	private const UNSAFE_SCHEMES = array( 'javascript', 'data', 'vbscript', 'file', 'blob', 'about', 'view-source', 'http', 'ftp', 'mailto', 'tel' );

	/**
	 * Describes it.
	 *
	 * @param string       $id            Its name in requests.
	 * @param string       $name          Its name for people.
	 * @param string       $host          Website that the description comes from. Empty when the app has only told it to us.
	 * @param list<string> $redirect_uris Where people may be sent back to.
	 */
	public function __construct(
		public string $id,
		public string $name,
		public string $host,
		public array $redirect_uris,
	) {
	}

	/**
	 * Whether people may be sent to this address. An app on the own computer
	 * may choose another port each time.
	 *
	 * @param string $uri The address.
	 */
	public function has_redirect_uri( string $uri ): bool {
		foreach ( self::is_safe_uri( $uri ) ? $this->redirect_uris : array() as $known ) {
			if ( $known === $uri || ( self::is_own_computer( $known ) && self::remove_port( $known ) === self::remove_port( $uri ) ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Whether an address can be used at all: https, an app with its own scheme,
	 * or a program on the own computer.
	 *
	 * @param string $uri The address.
	 */
	public static function is_safe_uri( string $uri ): bool {
		if ( strlen( $uri ) > 1000 || 1 !== preg_match( '~^([a-z][a-z0-9+.-]*)://[!-\~]+$~iD', $uri, $found ) || str_contains( $uri, '#' ) || str_contains( $uri, '\\' ) ) {
			return false;
		}
		$scheme = strtolower( $found[1] );
		if ( 'https' === $scheme ) {
			return '' !== (string) wp_parse_url( $uri, PHP_URL_HOST ) && null === wp_parse_url( $uri, PHP_URL_USER );
		}
		return self::is_own_computer( $uri ) || ! in_array( $scheme, self::UNSAFE_SCHEMES, true );
	}

	/**
	 * Whether a program on the computer of the person listens there.
	 *
	 * @param string $uri The address.
	 */
	private static function is_own_computer( string $uri ): bool {
		return 'http' === wp_parse_url( $uri, PHP_URL_SCHEME ) && null === wp_parse_url( $uri, PHP_URL_USER ) && in_array( wp_parse_url( $uri, PHP_URL_HOST ), array( '127.0.0.1', 'localhost', '[::1]' ), true );
	}

	/**
	 * The address without its port.
	 *
	 * @param string $uri The address.
	 */
	private static function remove_port( string $uri ): string {
		return (string) preg_replace( '~^(http://[^/:?\[]+|http://\[::1\]):\d+~', '$1', $uri );
	}
}
