<?php
/**
 * Tests of the signature for push services.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Platform;

use Pressylo\Platform\Auth\CosePublicKey;
use Pressylo\Platform\Crypto\Base64Url;
use Pressylo\Platform\Crypto\PublicKeyPem;
use Pressylo\Platform\Push\PushEncryptionException;
use Pressylo\Platform\Push\PushMessageEncryptor;
use Pressylo\Platform\Push\VapidAuthorization;
use PHPUnit\Framework\TestCase;

/**
 * The header has the form of RFC 8292, and its signature is right.
 */
final class VapidAuthorizationTest extends TestCase {

	private const EXAMPLE_HEADER = 'vapid t=eyJ0eXAiOiJKV1QiLCJhbGciOiJFUzI1NiJ9.eyJhdWQiOiJodHRwczovL3B1c2guZXhhbXBsZS5uZXQiLCJleHAiOjE0NTM1MjM3NjgsInN1YiI6Im1haWx0bzpwdXNoQGV4YW1wbGUuY29tIn0.i3CYb7t4xfxCDquptFOepC9GAu_HLGkMlMuCGSK2rpiUfnK9ojFwDXb1JrErtmysazNjjvW2L9OkSSHzvoD1oA, k=BA1Hxzyi1RUM1b5wjxsn7nGxAszw2u61m164i3MrAIxHF6YK5h4SDYic-dRuU_RCPCfA5aq9ojSwk5Y2EmClBPs';

	public function test_the_official_example_is_accepted_by_the_check_used_below(): void {
		self::assertSame( 'https://push.example.net', $this->read_verified_claims( self::EXAMPLE_HEADER )['aud'] );
	}

	public function test_headers_are_signed_correctly(): void {
		// Many times, because about one signature in 128 has a shorter number.
		$key           = PushMessageEncryptor::create_key();
		$authorization = new VapidAuthorization( $key, 'https://newspaper.example/' );
		for ( $attempt = 0; $attempt < 600; $attempt++ ) {
			$claims = $this->read_verified_claims( $authorization->create_header( 'https://push.example.net/send/abc?x=1', 1000 + $attempt ) );
		}
		self::assertSame(
			array(
				'aud' => 'https://push.example.net',
				'exp' => 1599 + 12 * 3600,
				'sub' => 'https://newspaper.example/',
			),
			$claims
		);
	}

	public function test_addresses_without_encryption_are_refused(): void {
		$authorization = new VapidAuthorization( PushMessageEncryptor::create_key(), 'https://newspaper.example/' );
		foreach ( array( 'http://push.example.net/', 'ftp://push.example.net/', '/send', '' ) as $endpoint ) {
			try {
				$authorization->create_header( $endpoint, 1000 );
				self::fail( "Accepted {$endpoint}" );
			} catch ( PushEncryptionException ) {
				$this->addToAssertionCount( 1 );
			}
		}
	}

	/**
	 * Checks the signature as a push service does.
	 *
	 * @param string $header The header.
	 * @return array<string, int|string>
	 */
	private function read_verified_claims( string $header ): array {
		self::assertSame( 1, preg_match( '/^vapid t=([\w-]+)\.([\w-]+)\.([\w-]{86}), k=([\w-]{87})$/D', $header, $parts ) );
		$signature = (string) Base64Url::decode( $parts[3] );
		$numbers   = '';
		foreach ( str_split( $signature, 32 ) as $number ) {
			$number   = ltrim( $number, "\0" );
			$number   = ord( $number[0] ) > 0x7f ? "\0" . $number : $number;
			$numbers .= "\x02" . chr( strlen( $number ) ) . $number;
		}
		$public_key = (string) PublicKeyPem::from_p256_point( (string) Base64Url::decode( $parts[4] ) );
		self::assertTrue( CosePublicKey::is_signature_valid( CosePublicKey::ES256, $public_key, $parts[1] . '.' . $parts[2], "\x30" . chr( strlen( $numbers ) ) . $numbers ) );
		self::assertSame(
			array(
				'typ' => 'JWT',
				'alg' => 'ES256',
			),
			json_decode( (string) Base64Url::decode( $parts[1] ), true )
		);
		return json_decode( (string) Base64Url::decode( $parts[2] ), true );
	}
}
