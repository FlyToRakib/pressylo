<?php
/**
 * The letter shapes of a font.
 *
 * @package Pressylo\Text
 */

declare( strict_types=1 );

namespace Pressylo\Text\Drawing;

use Pressylo\Text\Font\TrueType;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads outlines from the glyf table. A shape is a list of closed curves,
 * a curve is a list of quadratic pieces in font units, y upwards:
 * [start x, start y, control x, control y, end x, end y].
 */
final class Outlines {

	private const MOST_DEPTH = 6;

	/**
	 * The font.
	 *
	 * @var TrueType
	 */
	private TrueType $font;

	/**
	 * Shapes read so far.
	 *
	 * @var array<int, array<int, array{0: float, 1: float, 2: float, 3: float, 4: float, 5: float}>>
	 */
	private array $shapes = array();

	/**
	 * Constructor.
	 *
	 * @param TrueType $font The font.
	 */
	public function __construct( TrueType $font ) {
		$this->font = $font;
	}

	/**
	 * The curves of a glyph, all contours together.
	 *
	 * @param int $glyph Glyph id.
	 * @param int $depth How deep in composite glyphs.
	 * @return array<int, array{0: float, 1: float, 2: float, 3: float, 4: float, 5: float}>
	 */
	public function get_curves( int $glyph, int $depth = 0 ): array {
		if ( isset( $this->shapes[ $glyph ] ) ) {
			return $this->shapes[ $glyph ];
		}
		$data = $this->font->glyph_data( $glyph );
		if ( strlen( $data ) < 10 || $depth > self::MOST_DEPTH ) {
			return array();
		}
		$contours = self::i16( $data, 0 );

		$this->shapes[ $glyph ] = $contours >= 0 ? self::read_simple( $data, $contours ) : $this->read_composite( $data, $depth );
		return $this->shapes[ $glyph ];
	}

	/**
	 * A glyph made of own points.
	 *
	 * @param string $data     Glyph bytes.
	 * @param int    $contours Number of contours.
	 * @return array<int, array{0: float, 1: float, 2: float, 3: float, 4: float, 5: float}>
	 */
	private static function read_simple( string $data, int $contours ): array {
		if ( 0 === $contours || strlen( $data ) < 12 + 2 * $contours ) {
			return array();
		}
		$ends  = array_values( (array) unpack( 'n' . $contours, $data, 10 ) );
		$count = (int) end( $ends ) + 1;
		$at    = 12 + 2 * $contours + self::u16( $data, 10 + 2 * $contours );
		$size  = strlen( $data );
		$flags = array();
		$found = 0;
		while ( $found < $count && $at < $size ) {
			$flag    = ord( $data[ $at++ ] );
			$flags[] = $flag;
			++$found;
			if ( $flag & 8 && $at < $size ) {
				for ( $n = ord( $data[ $at++ ] ); $n > 0; $n-- ) {
					$flags[] = $flag;
					++$found;
				}
			}
		}
		$xs = self::read_coordinates( $data, $at, $flags, $count, 2, 16 );
		$ys = self::read_coordinates( $data, $at, $flags, $count, 4, 32 );
		if ( count( $ys ) < $count ) {
			return array();
		}
		$curves = array();
		$first  = 0;
		foreach ( $ends as $last ) {
			$points = array();
			for ( $i = $first; $i <= $last; $i++ ) {
				$points[] = array( (float) $xs[ $i ], (float) $ys[ $i ], (bool) ( $flags[ $i ] & 1 ) );
			}
			$first = (int) $last + 1;
			foreach ( self::connect( $points ) as $curve ) {
				$curves[] = $curve;
			}
		}
		return $curves;
	}

	/**
	 * One list of coordinates, each stored as a step from the one before.
	 *
	 * @param string          $data  Glyph bytes.
	 * @param int             $at    Place, moved forward.
	 * @param array<int, int> $flags Flags of the points.
	 * @param int             $count Number of points.
	 * @param int             $short Flag: one byte.
	 * @param int             $same  Flag: the same as before, or positive.
	 * @return array<int, int>
	 */
	private static function read_coordinates( string $data, int &$at, array $flags, int $count, int $short, int $same ): array {
		$out   = array();
		$value = 0;
		$size  = strlen( $data );
		for ( $i = 0; $i < $count; $i++ ) {
			$flag = $flags[ $i ] ?? 0;
			if ( $flag & $short ) {
				if ( $at >= $size ) {
					return array();
				}
				$step   = ord( $data[ $at++ ] );
				$value += $flag & $same ? $step : -$step;
			} elseif ( ! ( $flag & $same ) ) {
				if ( $at + 1 >= $size ) {
					return array();
				}
				$value += self::i16( $data, $at );
				$at    += 2;
			}
			$out[] = $value;
		}
		return $out;
	}

	/**
	 * Joins the points of one contour. Between two control points lies an
	 * unwritten point on the curve, in the middle.
	 *
	 * @param array<int, array{0: float, 1: float, 2: bool}> $points Points.
	 * @return array<int, array{0: float, 1: float, 2: float, 3: float, 4: float, 5: float}>
	 */
	private static function connect( array $points ): array {
		$count = count( $points );
		if ( $count < 2 ) {
			return array();
		}
		$first = 0;
		while ( $first < $count && ! $points[ $first ][2] ) {
			++$first;
		}
		if ( $first === $count ) {
			array_unshift( $points, array( ( $points[0][0] + $points[ $count - 1 ][0] ) / 2, ( $points[0][1] + $points[ $count - 1 ][1] ) / 2, true ) );
			$first = 0;
			++$count;
		}
		$curves  = array();
		$x       = $points[ $first ][0];
		$y       = $points[ $first ][1];
		$control = null;
		for ( $n = 1; $n <= $count; $n++ ) {
			$point = $points[ ( $first + $n ) % $count ];
			if ( $point[2] ) {
				$curves[] = array( $x, $y, $control ? $control[0] : ( $x + $point[0] ) / 2, $control ? $control[1] : ( $y + $point[1] ) / 2, $point[0], $point[1] );
				$x        = $point[0];
				$y        = $point[1];
				$control  = null;
				continue;
			}
			if ( $control ) {
				$middle_x = ( $control[0] + $point[0] ) / 2;
				$middle_y = ( $control[1] + $point[1] ) / 2;
				$curves[] = array( $x, $y, $control[0], $control[1], $middle_x, $middle_y );
				$x        = $middle_x;
				$y        = $middle_y;
			}
			$control = $point;
		}
		return $curves;
	}

	/**
	 * A glyph made of other glyphs, moved or scaled.
	 *
	 * @param string $data  Glyph bytes.
	 * @param int    $depth Depth.
	 * @return array<int, array{0: float, 1: float, 2: float, 3: float, 4: float, 5: float}>
	 */
	private function read_composite( string $data, int $depth ): array {
		$curves = array();
		$at     = 10;
		$size   = strlen( $data );
		for ( $guard = 0; $guard < 64 && $at + 6 <= $size; $guard++ ) {
			$flags = self::u16( $data, $at );
			$part  = self::u16( $data, $at + 2 );
			$at   += 4;
			$dx    = 0;
			$dy    = 0;
			// Steps in font units. Joining by point numbers does not occur in our fonts.
			if ( $flags & 1 ) {
				$dx  = $flags & 2 && $at + 4 <= $size ? self::i16( $data, $at ) : 0;
				$dy  = $flags & 2 && $at + 4 <= $size ? self::i16( $data, $at + 2 ) : 0;
				$at += 4;
			} else {
				$dx  = $flags & 2 ? self::i8( $data, $at ) : 0;
				$dy  = $flags & 2 ? self::i8( $data, $at + 1 ) : 0;
				$at += 2;
			}
			$a = 1.0;
			$b = 0.0;
			$c = 0.0;
			$d = 1.0;
			if ( $flags & 8 && $at + 2 <= $size ) {
				$a   = self::i16( $data, $at ) / 16384;
				$d   = $a;
				$at += 2;
			} elseif ( $flags & 64 && $at + 4 <= $size ) {
				$a   = self::i16( $data, $at ) / 16384;
				$d   = self::i16( $data, $at + 2 ) / 16384;
				$at += 4;
			} elseif ( $flags & 128 && $at + 8 <= $size ) {
				$a   = self::i16( $data, $at ) / 16384;
				$b   = self::i16( $data, $at + 2 ) / 16384;
				$c   = self::i16( $data, $at + 4 ) / 16384;
				$d   = self::i16( $data, $at + 6 ) / 16384;
				$at += 8;
			}
			foreach ( $this->get_curves( $part, $depth + 1 ) as $curve ) {
				$curves[] = array(
					$a * $curve[0] + $c * $curve[1] + $dx,
					$b * $curve[0] + $d * $curve[1] + $dy,
					$a * $curve[2] + $c * $curve[3] + $dx,
					$b * $curve[2] + $d * $curve[3] + $dy,
					$a * $curve[4] + $c * $curve[5] + $dx,
					$b * $curve[4] + $d * $curve[5] + $dy,
				);
			}
			if ( ! ( $flags & 32 ) ) {
				break;
			}
		}
		return $curves;
	}

	/**
	 * An unsigned number of two bytes.
	 *
	 * @param string $data Bytes.
	 * @param int    $at   Place.
	 * @return int
	 */
	private static function u16( string $data, int $at ): int {
		return ( ord( $data[ $at ] ) << 8 ) | ord( $data[ $at + 1 ] );
	}

	/**
	 * A signed number of two bytes.
	 *
	 * @param string $data Bytes.
	 * @param int    $at   Place.
	 * @return int
	 */
	private static function i16( string $data, int $at ): int {
		$value = self::u16( $data, $at );
		return $value > 32767 ? $value - 65536 : $value;
	}

	/**
	 * A signed number of one byte.
	 *
	 * @param string $data Bytes.
	 * @param int    $at   Place.
	 * @return int
	 */
	private static function i8( string $data, int $at ): int {
		$value = ord( $data[ $at ] );
		return $value > 127 ? $value - 256 : $value;
	}
}
