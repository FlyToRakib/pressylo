<?php
/**
 * Tests of the codes of an authenticator app.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Unit\Platform;

use use PHPUnit\Framework\TestCase;;
use use Pressylo\Platform\Auth\TimeBasedCode;;
use use Pressylo\Platform\Auth\TwoFactorCheck;;

/**
 * The examples of RFC 6238.
 */
final class TimeBasedCodeTest extends TestCase {

	/**
	 * The key of the examples: the text "12345678901234567890" in Base32.
	 */
	private static function get_example_key(): string {
		$bits = '';
		foreach ( str_split( '12345678901234567890' ) as $letter ) {
			$bits .= str_pad( decbin( ord( $letter ) ), 8, '0', STR_PAD_LEFT );
		}
		return implode( '', array_map( static fn( string $five ): string => 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'[ bindec( $five ) ], str_split( $bits, 5 ) ) );
	}

	public function test_the_examples_of_the_standard(): void {
		foreach ( array(
			59          => '287082',
			1111111109  => '081804',
			1111111111  => '050471',
			1234567890  => '005924',
			2000000000  => '279037',
			20000000000 => '353130',
		) as $time => $code ) {
			self::assertSame( $code, TimeBasedCode::create_code( self::get_example_key(), intdiv( $time, 30 ) ) );
			self::assertSame( intdiv( $time, 30 ), TimeBasedCode::find_step( self::get_example_key(), $code, $time ) );
		}
	}

	public function test_a_clock_may_be_half_a_minute_wrong_but_not_more(): void {
		$code = TimeBasedCode::create_code( self::get_example_key(), 1000 );
		self::assertSame( 1000, TimeBasedCode::find_step( self::get_example_key(), $code, 1001 * 30 ) );
		self::assertSame( 1000, TimeBasedCode::find_step( self::get_example_key(), $code, 999 * 30 ) );
		self::assertNull( TimeBasedCode::find_step( self::get_example_key(), $code, 1003 * 30 ) );
	}

	public function test_digits_of_other_scripts(): void {
		foreach ( array( '123 456', '১২৩৪৫৬', '१२३४५६', '١٢٣٤٥٦', '۱۲۳۴۵۶', '123-456' ) as $typed ) {
			self::assertSame( '123456', TwoFactorCheck::read_digits( $typed ) );
		}
	}
}
