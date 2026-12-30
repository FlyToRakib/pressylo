<?php
/**
 * How a run of text looks.
 *
 * @package Pressylo\Text
 */

declare( strict_types=1 );

namespace Pressylo\Text\Layout;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Immutable: with() makes a changed copy.
 */
final class Style {

	/**
	 * Font family.
	 *
	 * @var string
	 */
	public string $family = 'sans';

	/**
	 * Size in pixels.
	 *
	 * @var float
	 */
	public float $size = 10.0;

	/**
	 * Bold.
	 *
	 * @var bool
	 */
	public bool $bold = false;

	/**
	 * Color, for example 0xB80000.
	 *
	 * @var int
	 */
	public int $color = 0;

	/**
	 * Line height, as a multiple of the size.
	 *
	 * @var float
	 */
	public float $line_height = 1.3;

	/**
	 * A style from options: family, size, bold, color and line_height.
	 *
	 * @param array<string, mixed> $options Options.
	 * @return self
	 */
	public static function make( array $options = array() ): self {
		return ( new self() )->with( $options );
	}

	/**
	 * A copy with some options changed.
	 *
	 * @param array<string, mixed> $options Options.
	 * @return self
	 */
	public function with( array $options ): self {
		$copy = clone $this;
		if ( isset( $options['family'] ) ) {
			$copy->family = (string) $options['family'];
		}
		if ( isset( $options['size'] ) ) {
			$copy->size = max( 1.0, min( 500.0, (float) $options['size'] ) );
		}
		if ( isset( $options['bold'] ) ) {
			$copy->bold = (bool) $options['bold'];
		}
		if ( isset( $options['color'] ) ) {
			$copy->color = (int) $options['color'];
		}
		if ( isset( $options['line_height'] ) ) {
			$copy->line_height = max( 0.5, min( 5.0, (float) $options['line_height'] ) );
		}
		return $copy;
	}

	/**
	 * What decides how text is shaped and measured (not colour or lines).
	 *
	 * @return string
	 */
	public function shape_key(): string {
		return $this->family . '|' . ( $this->bold ? 'b' : 'r' );
	}
}
