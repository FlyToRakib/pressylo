<?php
/**
 * A shaped run of text placed on a line.
 *
 * @package Pressylo\Text
 */

declare( strict_types=1 );

namespace Pressylo\Text\Layout;

use Pressylo\Text\Font\Font;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One font, one style, one direction. Glyphs are in visual order, at
 * positions in font units from the piece's left edge on the baseline,
 * each with the text it stands for.
 */
final class Piece {

	/**
	 * Font.
	 *
	 * @var Font
	 */
	public Font $font;

	/**
	 * Style.
	 *
	 * @var Style
	 */
	public Style $style;

	/**
	 * Glyphs: [glyph id, x, y, text].
	 *
	 * @var array<int, array{0: int, 1: int, 2: int, 3: string}>
	 */
	public array $glyphs;

	/**
	 * Width in pixels.
	 *
	 * @var float
	 */
	public float $width;

	/**
	 * Left edge on the line, in pixels.
	 *
	 * @var float
	 */
	public float $x = 0.0;

	/**
	 * The text, in logical order.
	 *
	 * @var string
	 */
	public string $text;

	/**
	 * Whether glyphs and characters do not map one to one (shaped scripts,
	 * right to left, ligatures): such text is marked with its actual text.
	 *
	 * @var bool
	 */
	public bool $complex;

	/**
	 * Whether it is only spaces.
	 *
	 * @var bool
	 */
	public bool $space;

	/**
	 * Extra room given to each space when the line is justified, in pixels.
	 *
	 * @var float
	 */
	public float $stretch = 0.0;

	/**
	 * Constructor.
	 *
	 * @param Font                                                 $font    Font.
	 * @param Style                                                $style   Style.
	 * @param array<int, array{0: int, 1: int, 2: int, 3: string}> $glyphs  Glyphs.
	 * @param float                                                $width   Width (px).
	 * @param string                                               $text    Text.
	 * @param bool                                                 $complex Complex.
	 * @param bool                                                 $space   Spaces only.
	 */
	public function __construct( Font $font, Style $style, array $glyphs, float $width, string $text, bool $complex, bool $space ) {
		$this->font    = $font;
		$this->style   = $style;
		$this->glyphs  = $glyphs;
		$this->width   = $width;
		$this->text    = $text;
		$this->complex = $complex;
		$this->space   = $space;
	}
}
