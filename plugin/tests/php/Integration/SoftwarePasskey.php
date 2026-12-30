<?php
/**
 * A passkey made by software, for tests.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration;

use OpenSSLAsymmetricKey;
use Pressylo\Platform\Auth\CosePublicKey;
use Pressylo\Platform\Auth\SignInOrigin;
use Pressylo\Platform\Crypto\Base64Url;

/**
 * Answers like a browser with a good device (algorithm ES256).
 */
final class SoftwarePasskey {

	private const PERSON_CHECKED = 0x05;
	private const HAS_KEY        = 0x40;

	/**
	 * Private key.
	 *
	 * @var OpenSSLAsymmetricKey
	 */
	private readonly OpenSSLAsymmetricKey $key;

	/**
	 * Its name.
	 *
	 * @var string
	 */
	private readonly string $id;

	/**
	 * How often it was used.
	 *
	 * @var int
	 */
	private int $counter = 0;

	public function __construct() {
		$key = openssl_pkey_new(
			array(
				'curve_name'       => 'prime256v1',
				'private_key_type' => OPENSSL_KEYTYPE_EC,
			)
		);
		if ( ! $key ) {
			throw new \RuntimeException( 'No key.' );
		}
		$this->key = $key;
		$this->id  = random_bytes( 32 );
	}

	/**
	 * Answer to "make a passkey".
	 *
	 * @return array<string, string>
	 */
	public function register( string $challenge, string $origin = '' ): array {
		$point = openssl_pkey_get_details( $this->key )['ec'];
		// CBOR: a map of five entries, 1 => 2, 3 => -7, -1 => 1, -2 => x, -3 => y.
		$public_key = "\xa5\x01\x02\x03" . chr( 0x20 - CosePublicKey::ES256 - 1 ) . "\x20\x01\x21\x58\x20" . str_pad( $point['x'], 32, "\0", STR_PAD_LEFT ) . "\x22\x58\x20" . str_pad( $point['y'], 32, "\0", STR_PAD_LEFT );
		$data       = $this->describe_device( self::PERSON_CHECKED | self::HAS_KEY ) . str_repeat( "\0", 16 ) . pack( 'n', strlen( $this->id ) ) . $this->id . $public_key;
		return array(
			'client_data_json'   => Base64Url::encode( self::describe_page( 'webauthn.create', $challenge, $origin ) ),
			'attestation_object' => Base64Url::encode( "\xa3\x63fmt\x64none\x67attStmt\xa0\x68authData\x58" . chr( strlen( $data ) ) . $data ),
		);
	}

	/**
	 * Answer to "sign in".
	 *
	 * @return array<string, string>
	 */
	public function sign_in( string $challenge, string $origin = '' ): array {
		++$this->counter;
		$page   = self::describe_page( 'webauthn.get', $challenge, $origin );
		$device = $this->describe_device( self::PERSON_CHECKED );
		openssl_sign( $device . hash( 'sha256', $page, true ), $signature, $this->key, OPENSSL_ALGO_SHA256 );
		return array(
			'credential_id'      => Base64Url::encode( $this->id ),
			'client_data_json'   => Base64Url::encode( $page ),
			'authenticator_data' => Base64Url::encode( $device ),
			'signature'          => Base64Url::encode( $signature ),
		);
	}

	/**
	 * What the browser says about the page.
	 */
	private static function describe_page( string $type, string $challenge, string $origin ): string {
		return (string) wp_json_encode(
			array(
				'type'        => $type,
				'challenge'   => $challenge,
				'origin'      => '' === $origin ? SignInOrigin::get() : $origin,
				'crossOrigin' => false,
			)
		);
	}

	/**
	 * What the device says.
	 */
	private function describe_device( int $flags ): string {
		return hash( 'sha256', (string) wp_parse_url( home_url(), PHP_URL_HOST ), true ) . chr( $flags ) . pack( 'N', $this->counter );
	}
}
