<?php
/**
 * How much of each pixel a shape covers.
 *
 * @package Pressylo\Text
 */

declare( strict_types=1 );

namespace Pressylo\Text\Drawing;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Every edge adds the area that it covers to its row. The running sum of a
 * row is then the exact coverage of each pixel. Letters that touch or
 * overlap are summed together, so no fine line appears between them.
 */
final class Coverage {

	/**
	 * Changes of the coverage: row => ( column => change ).
	 *
	 * @var array<int, array<int, float>>
	 */
	private array $rows = array();

	/**
	 * Adds a quadratic curve, in pixels, y downwards.
	 *
	 * @param float $x0 Start.
	 * @param float $y0 Start.
	 * @param float $x1 Control point.
	 * @param float $y1 Control point.
	 * @param float $x2 End.
	 * @param float $y2 End.
	 * @return void
	 */
	public function add_curve( float $x0, float $y0, float $x1, float $y1, float $x2, float $y2 ): void {
		// The distance of the curve from a straight line decides the number of steps.
		$bend  = max( abs( $x0 - 2 * $x1 + $x2 ), abs( $y0 - 2 * $y1 + $y2 ) );
		$steps = $bend < 0.05 ? 1 : min( 32, 1 + (int) sqrt( $bend * 3 ) );
		$x     = $x0;
		$y     = $y0;
		for ( $n = 1; $n <= $steps; $n++ ) {
			$t      = $n / $steps;
			$u      = 1 - $t;
			$next_x = $n === $steps ? $x2 : $u * $u * $x0 + 2 * $u * $t * $x1 + $t * $t * $x2;
			$next_y = $n === $steps ? $y2 : $u * $u * $y0 + 2 * $u * $t * $y1 + $t * $t * $y2;
			$this->add_line( $x, $y, $next_x, $next_y );
			$x = $next_x;
			$y = $next_y;
		}
	}

	/**
	 * Adds a straight edge.
	 *
	 * @param float $x0 Start.
	 * @param float $y0 Start.
	 * @param float $x1 End.
	 * @param float $y1 End.
	 * @return void
	 */
	public function add_line( float $x0, float $y0, float $x1, float $y1 ): void {
		if ( $y0 === $y1 ) {
			return;
		}
		$direction = 1.0;
		if ( $y0 > $y1 ) {
			list( $x0, $y0, $x1, $y1 ) = array( $x1, $y1, $x0, $y0 );
			$direction                 = -1.0;
		}
		$slope = ( $x1 - $x0 ) / ( $y1 - $y0 );
		$x     = $x0;
		$end   = (int) ceil( $y1 );
		for ( $row = (int) floor( $y0 ); $row < $end; $row++ ) {
			$height = min( $row + 1, $y1 ) - max( $row, $y0 );
			$next   = $x + $slope * $height;
			$this->add_part( $row, min( $x, $next ), max( $x, $next ), $height * $direction );
			$x = $next;
		}
	}

	/**
	 * Adds the part of an edge inside one row.
	 *
	 * @param int   $row   Row.
	 * @param float $left  Left end.
	 * @param float $right Right end.
	 * @param float $area  Height of the part, with its direction.
	 * @return void
	 */
	private function add_part( int $row, float $left, float $right, float $area ): void {
		$first = (int) floor( $left );
		$last  = (int) ceil( $right );
		if ( ! isset( $this->rows[ $row ] ) ) {
			$this->rows[ $row ] = array();
		}
		$cells = &$this->rows[ $row ];
		if ( $last <= $first + 1 ) {
			$share                = ( $left + $right ) / 2 - $first;
			$cells[ $first ]      = ( $cells[ $first ] ?? 0.0 ) + $area * ( 1 - $share );
			$cells[ $first + 1 ]  = ( $cells[ $first + 1 ] ?? 0.0 ) + $area * $share;
			return;
		}
		// Coverage of each pixel under the slope, as differences.
		$rise   = 1 / ( $right - $left );
		$before = 0.0;
		for ( $column = $first; $column < $last; $column++ ) {
			$from             = max( $left, (float) $column );
			$to               = min( $right, (float) $column + 1 );
			$middle           = ( ( $from + $to ) / 2 - $left ) * $rise;
			$covered          = $middle * ( $to - $from ) + ( $column + 1 - $to );
			$cells[ $column ] = ( $cells[ $column ] ?? 0.0 ) + $area * ( $covered - $before );
			$before           = $covered;
		}
		$cells[ $last ] = ( $cells[ $last ] ?? 0.0 ) + $area * ( 1 - $before );
	}

	/**
	 * Paints the shape with one color.
	 *
	 * @param \GdImage $image Picture in true color, with alpha blending on.
	 * @param int      $color Color, for example 0xB80000.
	 * @return void
	 */
	public function paint( \GdImage $image, int $color ): void {
		$width  = imagesx( $image );
		$height = imagesy( $image );
		foreach ( $this->rows as $row => $cells ) {
			if ( $row < 0 || $row >= $height || ! $cells ) {
				continue;
			}
			ksort( $cells );
			$columns = array_keys( $cells );
			$sum     = 0.0;
			foreach ( $columns as $n => $column ) {
				$sum += $cells[ $column ];
				// GD knows 128 steps: 0 is opaque, 127 is invisible.
				$alpha = 127 - (int) round( 127 * min( 1.0, abs( $sum ) ) );
				if ( $alpha > 126 ) {
					continue;
				}
				$from = max( 0, $column );
				$to   = min( $width, $columns[ $n + 1 ] ?? $column + 1 ) - 1;
				if ( $from === $to ) {
					imagesetpixel( $image, $from, $row, ( $alpha << 24 ) | $color );
				} elseif ( $from < $to ) {
					imagefilledrectangle( $image, $from, $row, $to, $row, ( $alpha << 24 ) | $color );
				}
			}
		}
	}
}
