<?php
/**
 * Paints typeset lines into a picture.
 *
 * @package Pressylo\Text
 */

declare( strict_types=1 );

namespace Pressylo\Text\Drawing;

use Pressylo\Text\Layout\Line;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * PHP's picture library draws letters one after the other and cannot join
 * Bangla or Arabic. So we paint the shapes ourselves, exactly where the
 * typesetter has put them.
 */
final class TextPainter {

	/**
	 * Outlines of the fonts used, by short name of the font.
	 *
	 * @var array<string, Outlines>
	 */
	private array $outlines = array();

	/**
	 * Paints lines below each other.
	 *
	 * @param \GdImage         $image Picture in true color.
	 * @param array<int, Line> $lines Lines of the typesetter.
	 * @param float            $x     Left edge of the text area.
	 * @param float            $y     Top edge of the text area.
	 * @return float Bottom edge of the last line.
	 */
	public function paint_lines( \GdImage $image, array $lines, float $x, float $y ): float {
		imagealphablending( $image, true );
		foreach ( $lines as $line ) {
			$baseline = $y + $line->baseline;
			$colors   = array();
			foreach ( $line->pieces as $piece ) {
				if ( $piece->space ) {
					continue;
				}
				$scale  = $piece->font->scale( $piece->style->size );
				$shapes = $this->outlines[ $piece->font->resource ] ??= new Outlines( $piece->font->file );
				$area   = $colors[ $piece->style->color ] ??= new Coverage();
				foreach ( $piece->glyphs as $glyph ) {
					$left = $x + $piece->x + $glyph[1] * $scale;
					$base = $baseline - $glyph[2] * $scale;
					foreach ( $shapes->get_curves( $glyph[0] ) as $curve ) {
						$area->add_curve(
							$left + $curve[0] * $scale,
							$base - $curve[1] * $scale,
							$left + $curve[2] * $scale,
							$base - $curve[3] * $scale,
							$left + $curve[4] * $scale,
							$base - $curve[5] * $scale
						);
					}
				}
			}
			foreach ( $colors as $color => $area ) {
				$area->paint( $image, $color );
			}
			$y += $line->height;
		}
		return $y;
	}
}
