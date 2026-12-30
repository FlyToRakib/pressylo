<?php
/**
 * Tests of the push encryption, with the official example of RFC 8291.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Unit\Platform;

use Pressylo\Platform\Crypto\Base64Url;
use Pressylo\Platform\Crypto\PublicKeyPem;
use Pressylo\Platform\Push\PushEncryptionException;
use Pressylo\Platform\Push\PushMessageEncryptor;
use PHPUnit\Framework\TestCase;

/**
 * The browser can read the message, and nobody else.
 */
final class PushMessageEncryptorTest extends TestCase {

	private const EXAMPLE_BROWSER_POINT  = 'BCVxsr7N_eNgVRqvHtD0zTZsEc6-VV-JvLexhqUzORcxaOzi6-AYWXvTBHm4bjyPjs7Vd8pZGH6SRpkNtoIAiw4';
	private const EXAMPLE_AUTHENTICATION = 'BTBZMqHH6r4Tts7J_aSIgg';
	private const EXAMPLE_SENDER_NUMBER  = 'yfWPiYE-n46HLnH0KqZOF1fJJU3MYrct3AELtAQ-oRw';
	private const EXAMPLE_SALT           = 'DGv6ra1nlYgDCS1FRnbzlw';
	private const EXAMPLE_BODY           = 'DGv6ra1nlYgDCS1FRnbzlwAAEABBBP4z9KsN6nGRTbVYI_c7VJSPQTBtkgcy27mlmlMoZIIgDll6e3vCYLocInmYWAmS6TlzAC8wEqKK6PBru3jl7A_yl95bQpu6cVPTpK4Mqgkf1CXztLVBSt2Ks3oZwbuwXPXLWyouBWLVWGNWQexSgSxsj_Qulcy4a-fN';

	public function test_official_example_gives_exactly_the_same_bytes(): void {
		$sender_key = openssl_pkey_new(
			array(
				'ec' => array(
					'curve_name' => 'prime256v1',
					'd'          => Base64Url::decode( self::EXAMPLE_SENDER_NUMBER ),
				),
			)
		);
		self::assertInstanceOf( \OpenSSLAsymmetricKey::class, $sender_key );

		$body = PushMessageEncryptor::encrypt( 'When I grow up, I want to be a watermelon', (string) Base64Url::decode( self::EXAMPLE_BROWSER_POINT ), (string) Base64Url::decode( self::EXAMPLE_AUTHENTICATION ), $sender_key, Base64Url::decode( self::EXAMPLE_SALT ) );

		self::assertSame( self::EXAMPLE_BODY, Base64Url::encode( $body ) );
	}

	public function test_only_the_right_browser_can_read_it(): void {
		$browser_key = PushMessageEncryptor::create_key();
		$secret      = random_bytes( 16 );
		$message     = str_repeat( 'আজকের প্রধান খবর। ', 60 );
		$body        = PushMessageEncryptor::encrypt( $message, PushMessageEncryptor::read_point( $browser_key ), $secret );

		self::assertSame( $message, $this->decrypt( $body, $browser_key, $secret ) );
		self::assertNull( $this->decrypt( $body, $browser_key, random_bytes( 16 ) ) );
		self::assertNull( $this->decrypt( $body, PushMessageEncryptor::create_key(), $secret ) );
		$body[100] = chr( ord( $body[100] ) ^ 1 );
		self::assertNull( $this->decrypt( $body, $browser_key, $secret ) );
	}

	public function test_the_same_message_never_looks_the_same(): void {
		$point = PushMessageEncryptor::read_point( PushMessageEncryptor::create_key() );
		self::assertNotSame( PushMessageEncryptor::encrypt( 'a', $point, str_repeat( 'a', 16 ) ), PushMessageEncryptor::encrypt( 'a', $point, str_repeat( 'a', 16 ) ) );
	}

	public function test_the_longest_message_fits_into_one_record(): void {
		$point = PushMessageEncryptor::read_point( PushMessageEncryptor::create_key() );
		self::assertSame( 4096, strlen( PushMessageEncryptor::encrypt( str_repeat( 'a', PushMessageEncryptor::MAXIMUM_MESSAGE_LENGTH ), $point, str_repeat( 'a', 16 ) ) ) );

		$this->expectException( PushEncryptionException::class );
		PushMessageEncryptor::encrypt( str_repeat( 'a', PushMessageEncryptor::MAXIMUM_MESSAGE_LENGTH + 1 ), $point, str_repeat( 'a', 16 ) );
	}

	public function test_damaged_subscriptions_are_refused(): void {
		$point = PushMessageEncryptor::read_point( PushMessageEncryptor::create_key() );
		foreach (
			array(
				array( substr( $point, 1 ), str_repeat( 'a', 16 ) ),
				array( "\x02" . substr( $point, 1 ), str_repeat( 'a', 16 ) ),
				array( "\x04" . str_repeat( "\x11", 64 ), str_repeat( 'a', 16 ) ),
				array( $point, 'short' ),
			) as list( $browser_point, $secret )
		) {
			try {
				PushMessageEncryptor::encrypt( 'a', $browser_point, $secret );
				self::fail( 'Accepted a damaged subscription.' );
			} catch ( PushEncryptionException ) {
				$this->addToAssertionCount( 1 );
			}
		}
		self::assertFalse( openssl_error_string(), 'No failure is left for other code.' );
	}

	public function test_only_correct_base64_is_read(): void {
		$bytes = random_bytes( 50 );
		self::assertSame( $bytes, Base64Url::decode( Base64Url::encode( $bytes ) ) );
		foreach ( array( 'a+b/', 'YQ==', "YQ\n", 'a b' ) as $text ) {
			self::assertNull( Base64Url::decode( $text ) );
		}
	}

	/**
	 * What the browser does, written apart from the encryption.
	 *
	 * @param string                $body        Body of the request.
	 * @param \OpenSSLAsymmetricKey $browser_key Key of the browser.
	 * @param string                $secret      Authentication secret of the browser.
	 */
	private function decrypt( string $body, \OpenSSLAsymmetricKey $browser_key, string $secret ): ?string {
		$salt          = substr( $body, 0, 16 );
		$sender_point  = substr( $body, 21, 65 );
		$encrypted     = substr( $body, 86, -16 );
		$shared_secret = openssl_pkey_derive( (string) PublicKeyPem::from_p256_point( $sender_point ), $browser_key );
		$first_key     = hash_hmac( 'sha256', (string) $shared_secret, $secret, true );
		$input_key     = hash_hmac( 'sha256', "WebPush: info\0" . PushMessageEncryptor::read_point( $browser_key ) . $sender_point . "\1", $first_key, true );
		$second_key    = hash_hmac( 'sha256', $input_key, $salt, true );
		$content_key   = substr( hash_hmac( 'sha256', "Content-Encoding: aes128gcm\0\1", $second_key, true ), 0, 16 );
		$nonce         = substr( hash_hmac( 'sha256', "Content-Encoding: nonce\0\1", $second_key, true ), 0, 12 );
		$message       = openssl_decrypt( $encrypted, 'aes-128-gcm', $content_key, OPENSSL_RAW_DATA, $nonce, substr( $body, -16 ) );
		return false === $message ? null : substr( $message, 0, -1 );
	}
}
