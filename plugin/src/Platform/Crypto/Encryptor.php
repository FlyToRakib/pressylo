<?php
/**
 * Encrypts short values.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Crypto;

use SodiumException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * For keys of outside services, news tips and similar values.
 * XChaCha20-Poly1305: nobody without the key can read or change them.
 */
final class Encryptor {

	/**
	 * Method of the encryption. Another one gets another name.
	 */
	private const PREFIX = 'p1.';

	/**
	 * The key.
	 *
	 * @param EncryptionKey $key Key of the newspaper.
	 */
	public function __construct( private readonly EncryptionKey $key ) {
	}

	/**
	 * Whether a text is the result of encrypt().
	 *
	 * @param string $text Text.
	 */
	public static function is_encrypted( string $text ): bool {
		return str_starts_with( $text, self::PREFIX );
	}

	/**
	 * Encrypts a value.
	 *
	 * @param string $value   Readable value.
	 * @param string $purpose Where it is stored, e.g. "people.national_id". It can only be read with the same purpose.
	 */
	public function encrypt( string $value, string $purpose ): string {
		$nonce = random_bytes( SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES );
		return self::PREFIX . $this->key->get_name() . '.' . Base64Url::encode( $nonce . sodium_crypto_aead_xchacha20poly1305_ietf_encrypt( $value, $purpose, $nonce, $this->key->get_for( 'values' ) ) );
	}

	/**
	 * Makes a value readable again.
	 *
	 * @param string $encrypted Result of encrypt().
	 * @param string $purpose   The same purpose.
	 * @throws EncryptionException When it was changed or belongs to another key.
	 */
	public function decrypt( string $encrypted, string $purpose ): string {
		$parts = explode( '.', $encrypted );
		$key   = 3 === count( $parts ) && self::is_encrypted( $encrypted ) ? $this->key->find_by_name( $parts[1], 'values' ) : null;
		$bytes = null === $key ? null : Base64Url::decode( $parts[2] );
		$value = false;
		if ( null !== $key && null !== $bytes && strlen( $bytes ) >= SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES + SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_ABYTES ) {
			$nonce = substr( $bytes, 0, SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES );
			try {
				$value = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt( substr( $bytes, strlen( $nonce ) ), $purpose, $nonce, $key );
			} catch ( SodiumException ) {
				$value = false;
			}
		}
		if ( ! is_string( $value ) ) {
			throw new EncryptionException( esc_html__( 'A protected value cannot be read.', 'pressylo' ) );
		}
		return $value;
	}

	/**
	 * Sum of a value, to find an exact match without decrypting. The same
	 * value always gives the same sum, but only with our key.
	 *
	 * @param string $value   Readable value.
	 * @param string $purpose Where it is stored.
	 */
	public function hash_for_search( string $value, string $purpose ): string {
		return hash_hmac( 'sha256', $value, $this->key->get_for( "search/{$purpose}" ) );
	}
}
