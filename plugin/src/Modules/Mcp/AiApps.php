<?php
/**
 * Knows apps.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Mcp;

use Pressylo\Platform\Http\HttpClient;
use Pressylo\Platform\Http\OutsideRequestException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * An app is known by an address with its description, or by a name that we gave
 * it. That name holds everything and is signed, so nothing is stored for apps
 * that never connect.
 */
final class AiApps {

	private const PREFIX    = 'app.';
	private const MOST_URIS = 10;

	/**
	 * What is needed.
	 *
	 * @param HttpClient $http Gets descriptions.
	 */
	public function __construct( private readonly HttpClient $http ) {
	}

	/**
	 * Gives a name to an app that describes itself.
	 *
	 * @param array<array-key, mixed> $description What it says.
	 * @return AiApp|null Null when its addresses cannot be used.
	 */
	public function add( array $description ): ?AiApp {
		$uris = self::read_uris( $description );
		if ( ! $uris ) {
			return null;
		}
		$name = self::read_name( $description );
		$data = self::encode(
			(string) wp_json_encode(
				array(
					'name' => $name,
					'uris' => $uris,
				)
			)
		);
		return new AiApp( self::PREFIX . $data . '.' . self::sign( $data ), $name, '', $uris );
	}

	/**
	 * Finds an app. May ask another server, so only for people who are signed in.
	 *
	 * @param string $id Its name.
	 * @return AiApp|null Null when it is not known.
	 */
	public function find( string $id ): ?AiApp {
		if ( str_starts_with( $id, self::PREFIX ) ) {
			$parts = explode( '.', substr( $id, strlen( self::PREFIX ) ) );
			$data  = 2 === count( $parts ) && hash_equals( self::sign( $parts[0] ), $parts[1] ) ? json_decode( self::decode( $parts[0] ), true ) : null;
			return is_array( $data ) ? new AiApp( $id, $data['name'], '', $data['uris'] ) : null;
		}
		return $this->load( $id );
	}

	/**
	 * Reads the description behind an address.
	 *
	 * @param string $url The address, which is also the name of the app.
	 */
	private function load( string $url ): ?AiApp {
		$host = (string) wp_parse_url( $url, PHP_URL_HOST );
		if ( 'https' !== wp_parse_url( $url, PHP_URL_SCHEME ) || '' === $host || strlen( (string) wp_parse_url( $url, PHP_URL_PATH ) ) < 2 || ! AiApp::is_safe_uri( $url ) ) {
			return null;
		}
		$cache = 'pressylo_ai_app_' . md5( $url );
		$data  = get_transient( $cache );
		if ( ! is_array( $data ) ) {
			try {
				$answer = $this->http->request( 'ai_app_' . substr( md5( $host ), 0, 12 ), 'GET', $url, array( 'Accept' => 'application/json' ), '', 8, false, 20_000 );
			} catch ( OutsideRequestException ) {
				return null;
			}
			$data = 200 === $answer['status'] ? json_decode( $answer['body'], true ) : null;
			if ( ! is_array( $data ) || ( $data['client_id'] ?? '' ) !== $url || ! self::read_uris( $data ) ) {
				return null;
			}
			set_transient( $cache, $data, HOUR_IN_SECONDS );
		}
		return new AiApp( $url, self::read_name( $data ), $host, self::read_uris( $data ) );
	}

	/**
	 * Addresses of a description that can be used.
	 *
	 * @param array<array-key, mixed> $description What the app says.
	 * @return list<string> Empty when one of them is not safe.
	 */
	private static function read_uris( array $description ): array {
		$uris = $description['redirect_uris'] ?? null;
		if ( ! is_array( $uris ) || ! $uris || count( $uris ) > self::MOST_URIS ) {
			return array();
		}
		foreach ( $uris as $uri ) {
			if ( ! is_string( $uri ) || ! AiApp::is_safe_uri( $uri ) ) {
				return array();
			}
		}
		return array_values( $uris );
	}

	/**
	 * Name of an app, for people.
	 *
	 * @param array<array-key, mixed> $description What the app says.
	 */
	private static function read_name( array $description ): string {
		$name = is_string( $description['client_name'] ?? null ) ? sanitize_text_field( $description['client_name'] ) : '';
		return '' === $name ? __( 'An app without a name', 'pressylo' ) : mb_substr( $name, 0, 80 );
	}

	/**
	 * Signature of a name that we gave.
	 *
	 * @param string $data What is signed.
	 */
	private static function sign( string $data ): string {
		return hash_hmac( 'sha256', "pressylo_ai_app|{$data}", wp_salt( 'auth' ) );
	}

	/**
	 * Letters for addresses.
	 *
	 * @param string $text Any text.
	 */
	public static function encode( string $text ): string {
		return rtrim( strtr( base64_encode( $text ), '+/', '-_' ), '=' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- The form that OAuth wants.
	}

	/**
	 * Back from letters for addresses.
	 *
	 * @param string $letters From encode().
	 */
	private static function decode( string $letters ): string {
		return (string) base64_decode( strtr( $letters, '-_', '+/' ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- The form that OAuth wants.
	}
}
