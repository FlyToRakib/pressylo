<?php
/**
 * The bidi algorithm and line breaking against Unicode's own test data.
 *
 * @package Pressylo
 */

namespace Pressylo\Tests\Unit\Text;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Pressylo\Text\Layout\Bidi;
use Pressylo\Text\Layout\LineBreak;
use Pressylo\Text\Layout\Unicode;

/**
 * The fixtures are every 100th case of BidiCharacterTest.txt and every 8th
 * of LineBreakTest.txt (Unicode 15.1). The whole files pass too.
 */
#[CoversClass( \Pressylo\Text\Layout\Bidi::class )]
#[CoversClass( \Pressylo\Text\Layout\LineBreak::class )]
#[CoversClass( \Pressylo\Text\Layout\Unicode::class )]
final class UnicodeAlgorithmsTest extends TestCase {

	/**
	 * A fixture's lines.
	 *
	 * @param string $name File.
	 * @return array<int, string>
	 */
	private static function lines( string $name ): array {
		return array_values( array_filter( array_map( 'trim', (array) file( dirname( __DIR__, 2 ) . '/fixtures/text/' . $name ) ) ) );
	}

	/**
	 * Levels and visual order match BidiCharacterTest.
	 */
	public function test_bidi_matches_the_unicode_tests(): void {
		$failed = array();
		foreach ( self::lines( 'bidi-sample.txt' ) as $line ) {
			list( $hex, $dir, , $levels, $order ) = explode( ';', $line );
			$codes                                = array_map( 'hexdec', explode( ' ', $hex ) );
			$got                                  = Bidi::levels( $codes, 2 === (int) $dir ? null : (int) $dir );
			$kept                                 = array();
			$ok                                   = true;
			foreach ( explode( ' ', $levels ) as $i => $want ) {
				if ( 'x' !== $want ) {
					$kept[ $i ] = $got[ $i ];
					$ok         = $ok && (int) $want === $got[ $i ];
				}
			}
			$keys   = array_keys( $kept );
			$visual = array_map( static fn( int $k ): int => $keys[ $k ], Bidi::reorder( array_values( $kept ) ) );
			if ( ! $ok || implode( ' ', $visual ) !== trim( $order ) ) {
				$failed[] = $line;
			}
		}
		$this->assertSame( array(), $failed );
	}

	/**
	 * Break opportunities match LineBreakTest.
	 */
	public function test_signs_stay_at_their_place(): void {
		foreach ( array( 'A+', 'B-', '+880 1711 000123', '-$5.00' ) as $text ) {
			$codes = Unicode::code_points( Bidi::keep_signs( $text ) );
			$drawn = implode( '', array_map( static fn( int $place ): string => (string) mb_chr( $codes[ $place ] ), Bidi::reorder( Bidi::levels( $codes, 1 ) ) ) );
			self::assertSame( $text, str_replace( "\u{200E}", '', $drawn ) );
		}
		// Ranges and dates keep their order from right to left.
		self::assertSame( '2026-12-28 – 2027-01-04', Bidi::keep_signs( '2026-12-28 – 2027-01-04' ) );
	}

	public function test_line_breaks_match_the_unicode_tests(): void {
		$failed = array();
		foreach ( self::lines( 'linebreak-sample.txt' ) as $line ) {
			$codes = array();
			$want  = array();
			foreach ( preg_split( '/\s+/', $line ) as $token ) {
				if ( '÷' === $token || '×' === $token ) {
					$want[] = '÷' === $token ? 1 : 0;
				} else {
					$codes[] = hexdec( $token );
				}
			}
			$got = array_map( static fn( int $o ): int => $o > 0 ? 1 : 0, LineBreak::opportunities( $codes ) );
			if ( $got !== $want ) {
				$failed[] = $line;
			}
		}
		$this->assertSame( array(), $failed );
	}

	/**
	 * Invalid UTF-8 becomes U+FFFD rather than vanishing or failing.
	 */
	public function test_invalid_utf8_is_replaced(): void {
		$this->assertSame( array( 0x61, 0xFFFD, 0x62 ), Unicode::code_points( "a\xC3b" ) );
		$this->assertSame( array( 0xFFFD, 0xFFFD, 0xFFFD ), Unicode::code_points( "\xED\xA0\x80" ), 'Maximal subparts: an encoded surrogate is three.' );
		$this->assertSame( "a\u{FFFD}b\u{FFFD}", Unicode::utf8( array( 0x61, 0xD800, 0x62, 0x110000 ) ) );
		$this->assertSame( "\xFF\xFD\x00a", Unicode::utf16be( array( 0xDC00, 0x61 ) ) );
	}

	/**
	 * The tables answer for the scripts the engine shapes.
	 */
	public function test_tables(): void {
		$this->assertSame( 'Bengali', Unicode::script( 0x0995 ) );
		$this->assertSame( 'Arabic', Unicode::script( 0x0628 ) );
		$this->assertSame( 'AL', Unicode::bidi( 0x0628 ) );
		$this->assertSame( 'D', Unicode::joining( 0x0628 ) );
		$this->assertSame( 'Virama', Unicode::indic_syllabic( 0x09CD ) );
		$this->assertSame( 0x0029, Unicode::mirror( 0x0028 ) );
		$this->assertTrue( Unicode::is_mark( 0x09BF ) );
	}
}
