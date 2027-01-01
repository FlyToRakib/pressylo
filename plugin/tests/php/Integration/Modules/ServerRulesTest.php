<?php
/**
 * Tests of the rules that the server needs for readable addresses.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Modules;

use Pressylo\Modules\Articles\ServerRules;

/**
 * No website gets addresses that its server cannot show.
 */
final class ServerRulesTest extends NewsroomTestCase {

	/**
	 * Asks with an answer of the server.
	 *
	 * @param int $status Its answer to an address that is no file.
	 */
	private static function try_with( int $status ): bool {
		$answer = static fn(): array => array(
			'headers'  => array(),
			'body'     => '',
			'cookies'  => array(),
			'filename' => null,
			'response' => array(
				'code'    => $status,
				'message' => '',
			),
		);
		add_filter( 'pre_http_request', $answer );
		try {
			return self::get( ServerRules::class )->prepare();
		} finally {
			remove_filter( 'pre_http_request', $answer );
		}
	}

	public function test_readable_addresses_need_a_server_that_shows_them(): void {
		$before = (string) get_option( 'permalink_structure' );
		update_option( 'permalink_structure', '' );
		try {
			self::assertFalse( self::try_with( 404 ) );
			self::assertTrue( self::try_with( 200 ) );
			self::assertSame( '', get_option( 'permalink_structure' ) );
			// What works already is not tried again.
			update_option( 'permalink_structure', '/%postname%/' );
			self::assertTrue( self::try_with( 404 ) );
		} finally {
			update_option( 'permalink_structure', $before );
		}
	}
}
