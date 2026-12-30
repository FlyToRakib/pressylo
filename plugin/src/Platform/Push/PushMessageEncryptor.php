<?php
/**
 * Encrypts a push message, so that only one browser can read it.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Push;

use Pressylo\Platform\Crypto\OpenSslErrors;
use Pressylo\Platform\Crypto\PublicKeyPem;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * RFC 8291 (web push) with the format of RFC 8188 (aes128gcm). The push
 * services of Google, Apple and Mozilla only see encrypted data.
 */
final class PushMessageEncryptor {

	/**
	 * Longest message: 4096 bytes minus header, padding mark and check value.
	 */
	public const MAXIMUM_MESSAGE_LENGTH = 3993;

	private const AUTHENTICATION_SECRET_LENGTH = 16;
	private const SALT_LENGTH                  = 16;
	private const RECORD_SIZE                  = 4096;
	private const LAST_RECORD_MARK             = "\x02";

	/**
	 * Encrypts one message.
	 *
	 * @param string                     $message                Text, at most 3993 bytes.
	 * @param string                     $browser_key            `p256dh` of the subscription (binary).
	 * @param string                     $authentication_secret  `auth` of the subscription (binary).
	 * @param \OpenSSLAsymmetricKey|null $sender_key             Only for the official example. Normally new for each message.
	 * @param string|null                $salt                   Only for the official example. Normally random.
	 * @return string Body of the request, sent with "Content-Encoding: aes128gcm".
	 * @throws PushEncryptionException When it cannot be encrypted.
	 */
	public static function encrypt( string $message, string $browser_key, string $authentication_secret, ?\OpenSSLAsymmetricKey $sender_key = null, ?string $salt = null ): string {
		if ( strlen( $message ) > self::MAXIMUM_MESSAGE_LENGTH ) {
			throw new PushEncryptionException( 'The message is too long.' );
		}
		$browser_key_pem = PublicKeyPem::from_p256_point( $browser_key );
		if ( null === $browser_key_pem || self::AUTHENTICATION_SECRET_LENGTH !== strlen( $authentication_secret ) ) {
			throw new PushEncryptionException( 'The subscription of the browser is not valid.' );
		}

		$sender_key  ??= self::create_key();
		$salt        ??= random_bytes( self::SALT_LENGTH );
		$sender_point  = self::read_point( $sender_key );
		$shared_secret = openssl_pkey_derive( $browser_key_pem, $sender_key );
		if ( false === $shared_secret ) {
			OpenSslErrors::clear();
			throw new PushEncryptionException( 'No common secret could be made.' );
		}

		$input_key   = hash_hkdf( 'sha256', $shared_secret, 32, "WebPush: info\0" . $browser_key . $sender_point, $authentication_secret );
		$content_key = hash_hkdf( 'sha256', $input_key, 16, "Content-Encoding: aes128gcm\0", $salt );
		$nonce       = hash_hkdf( 'sha256', $input_key, 12, "Content-Encoding: nonce\0", $salt );

		$check_value = '';
		$encrypted   = openssl_encrypt( $message . self::LAST_RECORD_MARK, 'aes-128-gcm', $content_key, OPENSSL_RAW_DATA, $nonce, $check_value );
		if ( false === $encrypted ) {
			OpenSslErrors::clear();
			throw new PushEncryptionException( 'The message could not be encrypted.' );
		}
		return $salt . pack( 'N', self::RECORD_SIZE ) . chr( strlen( $sender_point ) ) . $sender_point . $encrypted . $check_value;
	}

	/**
	 * A new key on the curve P-256.
	 *
	 * @return \OpenSSLAsymmetricKey
	 * @throws PushEncryptionException When OpenSSL cannot make one.
	 */
	public static function create_key(): \OpenSSLAsymmetricKey {
		$key = openssl_pkey_new(
			array(
				'private_key_type' => OPENSSL_KEYTYPE_EC,
				'curve_name'       => 'prime256v1',
			)
		);
		OpenSslErrors::clear();
		if ( false === $key ) {
			throw new PushEncryptionException( 'OpenSSL cannot make a key on this server.' );
		}
		return $key;
	}

	/**
	 * The public half of a key, as browsers expect it.
	 *
	 * @param \OpenSSLAsymmetricKey $key Key on P-256.
	 * @return string 65 bytes.
	 * @throws PushEncryptionException When it is another kind of key.
	 */
	public static function read_point( \OpenSSLAsymmetricKey $key ): string {
		$details = openssl_pkey_get_details( $key );
		if ( ! isset( $details['ec']['x'], $details['ec']['y'] ) || 'prime256v1' !== $details['ec']['curve_name'] ) {
			throw new PushEncryptionException( 'This is not a key on P-256.' );
		}
		return "\x04" . str_pad( $details['ec']['x'], 32, "\0", STR_PAD_LEFT ) . str_pad( $details['ec']['y'], 32, "\0", STR_PAD_LEFT );
	}
}
