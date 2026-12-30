<?php
/**
 * Public keys in the form that OpenSSL reads.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Crypto;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Browsers send bare numbers. OpenSSL wants them in a PEM text.
 */
final class PublicKeyPem {

	/**
	 * Length of a point on P-256: "4", then two numbers of 32 bytes.
	 */
	public const P256_POINT_LENGTH = 65;

	/**
	 * DER of "elliptic curve key on P-256", up to the point.
	 */
	private const P256_KEY_START = "\x30\x59\x30\x13\x06\x07\x2a\x86\x48\xce\x3d\x02\x01\x06\x08\x2a\x86\x48\xce\x3d\x03\x01\x07\x03\x42\x00";

	/**
	 * Key on the curve P-256.
	 *
	 * @param string $point Uncompressed point.
	 * @return string|null Null when it is not a point on the curve.
	 */
	public static function from_p256_point( string $point ): ?string {
		return self::P256_POINT_LENGTH === strlen( $point ) && "\x04" === $point[0]
			? self::from_der( self::P256_KEY_START . $point )
			: null;
	}

	/**
	 * Any key in DER.
	 *
	 * @param string $der Key.
	 * @return string|null Null when OpenSSL refuses it.
	 */
	public static function from_der( string $der ): ?string {
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- PEM is base64 by definition.
		$pem = "-----BEGIN PUBLIC KEY-----\n" . chunk_split( base64_encode( $der ), 64, "\n" ) . "-----END PUBLIC KEY-----\n";
		$key = openssl_pkey_get_public( $pem );
		OpenSslErrors::clear();
		return false === $key ? null : $pem;
	}
}
