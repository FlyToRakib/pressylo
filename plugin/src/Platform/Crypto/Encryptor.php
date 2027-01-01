<?php
/**
 * Encrypts short values.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Crypto;

use Pressylo\Platform\Settings\OptionCreator;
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
	 * The key for fingerprints. It is encrypted itself and stays the same when
	 * the main key is replaced. Otherwise links in old emails would stop working
	 * and blocked addresses would be forgotten.
	 */
	private const FINGERPRINT_OPTION  = 'pressylo_fingerprint_key';
	private const FINGERPRINT_PURPOSE = 'fingerprint_key';

	/**
	 * Keys for fingerprints by site.
	 *
	 * @var array<int, string>
	 */
	private array $fingerprint_keys = array();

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
	 * Encrypts a value with the present key when it still has an old one.
	 *
	 * @param string $encrypted Result of encrypt().
	 * @param string $purpose   The same purpose.
	 * @return string The same text when there is nothing to do.
	 */
	public function renew( string $encrypted, string $purpose ): string {
		$name = explode( '.', $encrypted )[1] ?? '';
		return self::is_encrypted( $encrypted ) && in_array( $name, $this->key->get_old_names(), true ) ? $this->encrypt( $this->decrypt( $encrypted, $purpose ), $purpose ) : $encrypted;
	}

	/**
	 * The same for the key of fingerprints.
	 */
	public function renew_fingerprint_key(): void {
		$stored = get_option( self::FINGERPRINT_OPTION );
		if ( is_string( $stored ) ) {
			update_option( self::FINGERPRINT_OPTION, $this->renew( $stored, self::FINGERPRINT_PURPOSE ), false );
		}
	}

	/**
	 * How an encrypted value begins.
	 *
	 * @param string $key_name Name of its key.
	 */
	public static function get_beginning( string $key_name ): string {
		return self::PREFIX . $key_name . '.';
	}

	/**
	 * Sum of a value, to find an exact match without decrypting. The same
	 * value always gives the same sum, but only with our key.
	 *
	 * @param string $value   Readable value.
	 * @param string $purpose Where it is stored.
	 */
	public function hash_for_search( string $value, string $purpose ): string {
		return hash_hmac( 'sha256', $value, EncryptionKey::derive( $this->get_fingerprint_key(), "search/{$purpose}" ) );
	}

	/**
	 * The key for fingerprints. Made once for each site.
	 */
	private function get_fingerprint_key(): string {
		$site_id = get_current_blog_id();
		if ( ! isset( $this->fingerprint_keys[ $site_id ] ) ) {
			$stored = get_option( self::FINGERPRINT_OPTION );
			if ( ! is_string( $stored ) ) {
				// Another request may have been first. Then its key counts.
				OptionCreator::create_if_missing( self::FINGERPRINT_OPTION, $this->encrypt( random_bytes( 32 ), self::FINGERPRINT_PURPOSE ) );
				$stored = (string) get_option( self::FINGERPRINT_OPTION );
			}
			$this->fingerprint_keys[ $site_id ] = $this->decrypt( $stored, self::FINGERPRINT_PURPOSE );
		}
		return $this->fingerprint_keys[ $site_id ];
	}
}
