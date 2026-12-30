<?php
/**
 * The public key of a passkey.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Auth;

use Pressylo\Platform\Crypto\OpenSslErrors;
use Pressylo\Platform\Crypto\PublicKeyPem;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Turns the key as the device sends it (COSE, RFC 9053) into one that
 * OpenSSL or sodium can check signatures with.
 *
 * Three kinds are enough: ES256 is on every phone and security key, RS256 on
 * Windows Hello, EdDSA on newer security keys.
 */
final class CosePublicKey {

	public const ES256 = -7;
	public const EDDSA = -8;
	public const RS256 = -257;

	/**
	 * Everything Pressylo accepts, best first. The browser gets the same list.
	 */
	public const ALGORITHMS = array( self::ES256, self::EDDSA, self::RS256 );

	private const FIELD_KEY_TYPE  = 1;
	private const FIELD_ALGORITHM = 3;
	private const FIELD_CURVE     = -1;
	private const FIELD_X         = -2;
	private const FIELD_Y         = -3;
	private const FIELD_MODULUS   = -1;
	private const FIELD_EXPONENT  = -2;

	private const KEY_TYPE_OKP = 1;
	private const KEY_TYPE_EC2 = 2;
	private const KEY_TYPE_RSA = 3;
	private const CURVE_P256   = 1;
	private const CURVE_25519  = 6;

	private const COORDINATE_LENGTH    = 32;
	private const MINIMUM_RSA_LENGTH   = 256;
	private const MAXIMUM_RSA_LENGTH   = 1024;
	private const MAXIMUM_RSA_EXPONENT = 4;

	/**
	 * DER of "RSA key".
	 */
	private const RSA_IDENTIFIER = "\x30\x0d\x06\x09\x2a\x86\x48\x86\xf7\x0d\x01\x01\x01\x05\x00";

	/**
	 * Reads the key.
	 *
	 * @param mixed $key Decoded COSE key.
	 * @return array{algorithm: int, public_key: string}
	 * @throws PasskeyVerificationException When it is not one of the three kinds.
	 */
	public static function read( mixed $key ): array {
		if ( ! is_array( $key ) ) {
			throw new PasskeyVerificationException( 'The public key is missing.' );
		}
		$algorithm = $key[ self::FIELD_ALGORITHM ] ?? null;
		$key_type  = $key[ self::FIELD_KEY_TYPE ] ?? null;

		if ( self::ES256 === $algorithm && self::KEY_TYPE_EC2 === $key_type ) {
			$public_key = self::read_p256( $key );
		} elseif ( self::EDDSA === $algorithm && self::KEY_TYPE_OKP === $key_type ) {
			$public_key = self::read_ed25519( $key );
		} elseif ( self::RS256 === $algorithm && self::KEY_TYPE_RSA === $key_type ) {
			$public_key = self::read_rsa( $key );
		} else {
			throw new PasskeyVerificationException( 'This kind of public key is not supported.' );
		}
		return array(
			'algorithm'  => $algorithm,
			'public_key' => $public_key,
		);
	}

	/**
	 * Checks a signature.
	 *
	 * @param int    $algorithm  One of the constants above.
	 * @param string $public_key As returned by read().
	 * @param string $message    What was signed.
	 * @param string $signature  The signature.
	 * @return bool
	 */
	public static function is_signature_valid( int $algorithm, string $public_key, string $message, string $signature ): bool {
		if ( self::EDDSA === $algorithm ) {
			return SODIUM_CRYPTO_SIGN_BYTES === strlen( $signature )
				&& SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES === strlen( $public_key )
				&& sodium_crypto_sign_verify_detached( $signature, $message, $public_key );
		}
		if ( ! in_array( $algorithm, array( self::ES256, self::RS256 ), true ) ) {
			return false;
		}
		$is_valid = 1 === openssl_verify( $message, $signature, $public_key, OPENSSL_ALGO_SHA256 );
		OpenSslErrors::clear();
		return $is_valid;
	}

	/**
	 * Key on the curve P-256.
	 *
	 * @param array<int|string, mixed> $key Decoded COSE key.
	 * @return string PEM.
	 * @throws PasskeyVerificationException When it is not valid.
	 */
	private static function read_p256( array $key ): string {
		$horizontal = $key[ self::FIELD_X ] ?? null;
		$vertical   = $key[ self::FIELD_Y ] ?? null;
		if ( self::CURVE_P256 !== ( $key[ self::FIELD_CURVE ] ?? null ) || ! is_string( $horizontal ) || ! is_string( $vertical ) || self::COORDINATE_LENGTH !== strlen( $horizontal ) || self::COORDINATE_LENGTH !== strlen( $vertical ) ) {
			throw new PasskeyVerificationException( 'The P-256 key is not valid.' );
		}
		return PublicKeyPem::from_p256_point( "\x04" . $horizontal . $vertical ) ?? throw new PasskeyVerificationException( 'The P-256 key is not a point on the curve.' );
	}

	/**
	 * Ed25519 key.
	 *
	 * @param array<int|string, mixed> $key Decoded COSE key.
	 * @return string 32 bytes.
	 * @throws PasskeyVerificationException When it is not valid.
	 */
	private static function read_ed25519( array $key ): string {
		$horizontal = $key[ self::FIELD_X ] ?? null;
		if ( self::CURVE_25519 !== ( $key[ self::FIELD_CURVE ] ?? null ) || ! is_string( $horizontal ) || SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES !== strlen( $horizontal ) ) {
			throw new PasskeyVerificationException( 'The Ed25519 key is not valid.' );
		}
		return $horizontal;
	}

	/**
	 * RSA key of at least 2048 bits.
	 *
	 * @param array<int|string, mixed> $key Decoded COSE key.
	 * @return string PEM.
	 * @throws PasskeyVerificationException When it is not valid.
	 */
	private static function read_rsa( array $key ): string {
		$modulus  = $key[ self::FIELD_MODULUS ] ?? null;
		$exponent = $key[ self::FIELD_EXPONENT ] ?? null;
		if ( ! is_string( $modulus ) || ! is_string( $exponent ) ) {
			throw new PasskeyVerificationException( 'The RSA key is not valid.' );
		}
		$modulus  = ltrim( $modulus, "\0" );
		$exponent = ltrim( $exponent, "\0" );
		if ( strlen( $modulus ) < self::MINIMUM_RSA_LENGTH || strlen( $modulus ) > self::MAXIMUM_RSA_LENGTH || '' === $exponent || "\x01" === $exponent || strlen( $exponent ) > self::MAXIMUM_RSA_EXPONENT ) {
			throw new PasskeyVerificationException( 'The RSA key is too weak or not valid.' );
		}
		$numbers = self::create_der( "\x30", self::create_der_number( $modulus ) . self::create_der_number( $exponent ) );
		return PublicKeyPem::from_der( self::create_der( "\x30", self::RSA_IDENTIFIER . self::create_der( "\x03", "\0" . $numbers ) ) ) ?? throw new PasskeyVerificationException( 'The RSA key is not valid.' );
	}

	/**
	 * A positive number in DER.
	 *
	 * @param string $bytes Number without zeros in front.
	 * @return string
	 */
	private static function create_der_number( string $bytes ): string {
		return self::create_der( "\x02", ( ord( $bytes[0] ) > 0x7f ? "\0" : '' ) . $bytes );
	}

	/**
	 * One DER element.
	 *
	 * @param string $type    Type byte.
	 * @param string $content Content.
	 * @return string
	 */
	private static function create_der( string $type, string $content ): string {
		$length = strlen( $content );
		if ( $length < 0x80 ) {
			return $type . chr( $length ) . $content;
		}
		$length_bytes = ltrim( pack( 'N', $length ), "\0" );
		return $type . chr( 0x80 | strlen( $length_bytes ) ) . $length_bytes . $content;
	}
}
