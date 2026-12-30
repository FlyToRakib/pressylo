<?php
/**
 * Text that fits into an area.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Photocards;

use Pressylo\Text\Layout\Line;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lines of the text engine with their measure.
 */
final readonly class CardText {

	/**
	 * Height of all lines.
	 *
	 * @var float
	 */
	public float $height;

	/**
	 * Width of the widest line.
	 *
	 * @var float
	 */
	public float $ink_width;

	/**
	 * Text.
	 *
	 * @param array<int, Line> $lines Its lines.
	 * @param float            $width Width of the area.
	 */
	public function __construct( public array $lines, public float $width ) {
		$this->height    = (float) array_sum( array_column( $lines, 'height' ) );
		$this->ink_width = (float) max( 0, ...array_column( $lines, 'width' ) );
	}
}
