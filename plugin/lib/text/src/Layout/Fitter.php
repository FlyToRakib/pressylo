<?php
/**
 * Finds the largest size at which a headline fits.
 *
 * @package Pressylo\Text
 */

declare( strict_types=1 );

namespace Pressylo\Text\Layout;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The lines are then made about equally long, so no word stands alone in
 * the last one.
 */
final class Fitter {

	/**
	 * Lines at the largest fitting size, or null when even the smallest
	 * size is too large.
	 *
	 * @param Typesetter         $typesetter Typesetter.
	 * @param string             $text       Text.
	 * @param Style              $style      Style. Its size is replaced.
	 * @param float              $width      Width of the area.
	 * @param float              $height     Height of the area.
	 * @param int                $most_lines Lines allowed.
	 * @param int                $smallest   Smallest size.
	 * @param int                $largest    Largest size.
	 * @param string             $align      Alignment.
	 * @param array<string, int> $marked Colors of single words.
	 * @return array<int, Line>|null
	 */
	public static function fit( Typesetter $typesetter, string $text, Style $style, float $width, float $height, int $most_lines, int $smallest, int $largest, string $align = 'start', array $marked = array() ): ?array {
		$low  = $smallest;
		$high = $largest;
		$size = null;
		while ( $low <= $high ) {
			$middle = intdiv( $low + $high, 2 );
			$lines  = $typesetter->lines( array( array( $text, $style->with( array( 'size' => $middle ) ) ) ), $width );
			if ( count( $lines ) <= $most_lines && Typesetter::height( $lines ) <= $height && self::keeps_words( $typesetter, $text, $style->with( array( 'size' => $middle ) ), $width ) ) {
				$size = $middle;
				$low  = $middle + 1;
			} else {
				$high = $middle - 1;
			}
		}
		if ( null === $size ) {
			return null;
		}
		$style = $style->with( array( 'size' => $size ) );
		$span  = self::mark_words( $text, $style, $marked );
		$count = count( $typesetter->lines( $span, $width ) );
		$low   = $width / 2;
		$high  = $width;
		for ( $step = 0; $step < 7 && $count > 1; $step++ ) {
			$middle = ( $low + $high ) / 2;
			if ( count( $typesetter->lines( $span, $middle ) ) > $count || ! self::keeps_words( $typesetter, $text, $style, $middle ) ) {
				$low = $middle;
			} else {
				$high = $middle;
			}
		}
		$lines = $typesetter->lines( $span, $high, $align );
		// Fonts differ in height. The same distance everywhere looks calm.
		$row      = 0.0;
		$baseline = 0.0;
		foreach ( $lines as $line ) {
			$row      = max( $row, $line->height );
			$baseline = max( $baseline, $line->baseline );
		}
		$shift = 'center' === $align ? ( $width - $high ) / 2 : 0.0;
		foreach ( $lines as $line ) {
			$line->height   = $row;
			$line->baseline = $baseline;
			foreach ( $line->pieces as $piece ) {
				$piece->x += $shift + ( self::is_right( $align, $text ) ? $width - $high : 0.0 );
			}
		}
		return $lines;
	}

	/**
	 * Gives single words another color.
	 *
	 * @param string             $text   Text.
	 * @param Style              $style  Style of all others.
	 * @param array<string, int> $marked Colors of words.
	 * @return array<int, array{0: string, 1: Style}>
	 */
	private static function mark_words( string $text, Style $style, array $marked ): array {
		if ( ! $marked ) {
			return array( array( $text, $style ) );
		}
		$spans = array();
		foreach ( (array) preg_split( '/(\s+)/u', $text, -1, PREG_SPLIT_DELIM_CAPTURE ) as $word ) {
			$word    = (string) $word;
			$plain   = (string) preg_replace( '/^[^\p{L}\p{M}\p{N}]+|[^\p{L}\p{M}\p{N}]+$/u', '', $word );
			$color   = $marked[ $plain ] ?? null;
			$spans[] = array( $word, null === $color ? $style : $style->with( array( 'color' => $color ) ) );
		}
		return $spans;
	}

	/**
	 * Whether every word fits in a line, so none is cut.
	 *
	 * @param Typesetter $typesetter Typesetter.
	 * @param string     $text       Text.
	 * @param Style      $style      Style.
	 * @param float      $width      Width.
	 * @return bool
	 */
	private static function keeps_words( Typesetter $typesetter, string $text, Style $style, float $width ): bool {
		foreach ( (array) preg_split( '/\s+/u', $text ) as $word ) {
			if ( $typesetter->measure( array( array( (string) $word, $style ) ) ) > $width ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Whether the lines stand at the right edge.
	 *
	 * @param string $align Alignment.
	 * @param string $text  Text.
	 * @return bool
	 */
	private static function is_right( string $align, string $text ): bool {
		$is_rtl = 1 === Bidi::direction( Unicode::code_points( $text ) );
		return 'right' === $align || ( 'start' === $align && $is_rtl ) || ( 'end' === $align && ! $is_rtl );
	}
}
