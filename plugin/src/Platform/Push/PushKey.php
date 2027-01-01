<?php
/**
 * The key that proves who sends push messages.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Push;

use OpenSSLAsymmetricKey;
use Pressylo\Platform\Crypto\Base64Url;
use Pressylo\Platform\Crypto\Encryptor;
use Pressylo\Platform\Settings\OptionCreator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Made once for each site. The private part is encrypted.
 */
final class PushKey {

	private const OPTION  = 'pressylo_push_key';
	private const PURPOSE = 'push.private_key';

	/**
	 * What is needed.
	 *
	 * @param Encryptor $encryptor Protects the private part.
	 */
	public function __construct( private readonly Encryptor $encryptor ) {
	}

	/**
	 * The key.
	 *
	 * @throws PushEncryptionException When it cannot be read.
	 */
	public function get(): OpenSSLAsymmetricKey {
		$stored = get_option( self::OPTION, '' );
		if ( ! is_string( $stored ) || '' === $stored ) {
			$pem = '';
			openssl_pkey_export( PushMessageEncryptor::create_key(), $pem );
			OptionCreator::create_if_missing( self::OPTION, $this->encryptor->encrypt( $pem, self::PURPOSE ) );
			// Another process may have been faster.
			wp_cache_delete( self::OPTION, 'options' );
			$stored = (string) get_option( self::OPTION, '' );
		}
		$key = openssl_pkey_get_private( $this->encryptor->decrypt( $stored, self::PURPOSE ) );
		return $key ? $key : throw new PushEncryptionException( 'The key for push messages cannot be read.' );
	}

	/**
	 * Encrypts it with the present key when it still has an old one.
	 */
	public function renew(): void {
		$stored = get_option( self::OPTION, '' );
		if ( is_string( $stored ) && '' !== $stored ) {
			update_option( self::OPTION, $this->encryptor->renew( $stored, self::PURPOSE ), false );
		}
	}

	/**
	 * The public part, as browsers want it.
	 */
	public function get_public(): string {
		return Base64Url::encode( PushMessageEncryptor::read_point( $this->get() ) );
	}
}
