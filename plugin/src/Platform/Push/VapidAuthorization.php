<?php
/**
 * Tells a push service who is sending.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Push;

use Pressylo\Platform\Crypto\Base64Url;
use Pressylo\Platform\Crypto\OpenSslErrors;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * RFC 8292 (VAPID): a short signed text, made with a key that belongs to
 * this website only. A stolen subscription is worthless without this key.
 */
final readonly class VapidAuthorization {

	/**
	 * The standard allows 24 hours. Apple refuses anything near that limit.
	 */
	private const VALID_FOR_SECONDS = 12 * 3600;

	private const NUMBER_LENGTH = 32;

	/**
	 * Creates the sender.
	 *
	 * @param \OpenSSLAsymmetricKey $key     Key of this website on P-256.
	 * @param string                $contact Address of the website or "mailto:…", for the push service.
	 */
	public function __construct( private \OpenSSLAsymmetricKey $key, private string $contact ) {
	}

	/**
	 * Value of the "Authorization" header for one subscription.
	 *
	 * @param string $endpoint Address given by the browser.
	 * @param int    $now      Time in seconds.
	 * @return string
	 * @throws PushEncryptionException When the address or key is not valid.
	 */
	public function create_header( string $endpoint, int $now ): string {
		$address = wp_parse_url( $endpoint );
		if ( ! is_array( $address ) || 'https' !== ( $address['scheme'] ?? '' ) || empty( $address['host'] ) ) {
			throw new PushEncryptionException( 'The address of the push service is not valid.' );
		}
		$service = 'https://' . $address['host'] . ( isset( $address['port'] ) ? ':' . $address['port'] : '' );
		$text    = self::encode_json(
			array(
				'typ' => 'JWT',
				'alg' => 'ES256',
			)
		) . '.' . self::encode_json(
			array(
				'aud' => $service,
				'exp' => $now + self::VALID_FOR_SECONDS,
				'sub' => $this->contact,
			)
		);

		$signature = '';
		if ( ! openssl_sign( $text, $signature, $this->key, OPENSSL_ALGO_SHA256 ) ) {
			OpenSslErrors::clear();
			throw new PushEncryptionException( 'The request could not be signed.' );
		}
		return 'vapid t=' . $text . '.' . Base64Url::encode( self::join_numbers( $signature ) ) . ', k=' . Base64Url::encode( PushMessageEncryptor::read_point( $this->key ) );
	}

	/**
	 * JSON in base64.
	 *
	 * @param array<string, int|string> $values Values.
	 * @return string
	 */
	private static function encode_json( array $values ): string {
		return Base64Url::encode( (string) wp_json_encode( $values, JSON_UNESCAPED_SLASHES ) );
	}

	/**
	 * OpenSSL gives the two numbers of a signature as DER. The web wants them
	 * side by side, 32 bytes each.
	 *
	 * @param string $der Signature of OpenSSL.
	 * @return string 64 bytes.
	 */
	private static function join_numbers( string $der ): string {
		$first_length  = ord( $der[3] );
		$first         = substr( $der, 4, $first_length );
		$second        = substr( $der, 4 + $first_length + 2 );
		$create_number = static fn( string $number ): string => str_pad( ltrim( $number, "\0" ), self::NUMBER_LENGTH, "\0", STR_PAD_LEFT );
		return $create_number( $first ) . $create_number( $second );
	}
}
