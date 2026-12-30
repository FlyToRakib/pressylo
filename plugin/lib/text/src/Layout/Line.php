<?php
/**
 * A typeset line.
 *
 * @package Pressylo\Text
 */

declare( strict_types=1 );

namespace Pressylo\Text\Layout;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Pieces in visual order, already placed for the line's alignment.
 */
final class Line {

	/**
	 * Pieces, left to right.
	 *
	 * @var array<int, Piece>
	 */
	public array $pieces = array();

	/**
	 * Width of what is drawn, in pixels.
	 *
	 * @var float
	 */
	public float $width = 0.0;

	/**
	 * Height of the line box, in pixels.
	 *
	 * @var float
	 */
	public float $height = 0.0;

	/**
	 * Baseline, from the top of the line box, in pixels.
	 *
	 * @var float
	 */
	public float $baseline = 0.0;
}
