<?php
/**
 * Shaping matches HarfBuzz glyph for glyph, position for position.
 *
 * @package Pressylo
 */

namespace Pressylo\Tests\Unit\Text;

use Pressylo\Text\Font\TrueType;
use Pressylo\Text\Shaping\Face;
use Pressylo\Text\Shaping\Run;
use Pressylo\Text\Shaping\Shaper;
use Pressylo\Text\Layout\Unicode;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The fixture holds HarfBuzz 8 (harfbuzzjs 0.4.15) output for Bengali,
 * Arabic, Latin, Cyrillic and Greek words in the bundled Noto fonts,
 * regular and bold: glyph ids, x and y of each glyph, and the run width.
 */
#[CoversClass( \Pressylo\Text\Shaping\Shaper::class )]
#[CoversClass( \Pressylo\Text\Shaping\IndicShaper::class )]
#[CoversClass( \Pressylo\Text\Shaping\ArabicShaper::class )]
#[CoversClass( \Pressylo\Text\OpenType\Engine::class )]
final class ShapingTest extends TestCase {

	/**
	 * Faces, read once.
	 *
	 * @var array<string, Face>
	 */
	private static array $faces = array();

	/**
	 * Cases from the fixture.
	 *
	 * @return array<string, array{0: array<string, mixed>}>
	 */
	public static function cases(): array {
		$cases = json_decode( (string) file_get_contents( dirname( __DIR__, 2 ) . '/fixtures/text/harfbuzz.json' ), true );
		$out   = array();
		foreach ( $cases as $n => $sample ) {
			$out[ $n . ' ' . $sample['font'] . ' ' . $sample['text'] ] = array( $sample );
		}
		return $out;
	}

	/**
	 * Each case shapes exactly as HarfBuzz does.
	 *
	 * @param array<string, mixed> $sample Case.
	 */
	#[DataProvider( 'cases' )]
	public function test_shapes_like_harfbuzz( array $sample ): void {
		$path = dirname( __DIR__, 4 ) . '/lib/text/fonts/' . $sample['font'];
		$face = self::$faces[ $path ] ??= new Face( TrueType::from_file( $path ) );
		$rtl  = (bool) $sample['rtl'];
		$run  = Run::resolve( Shaper::for_script( $sample['script'] )->shape( $face, Unicode::code_points( $sample['text'] ), 0, $rtl ), $rtl );
		$got  = array(
			'glyphs' => array_map( static fn( array $g ): array => array( $g[0], $g[1], $g[2] ), $run->glyphs ),
			'width'  => $run->width,
		);
		$this->assertSame( $sample['expected'], $got );
	}
}
