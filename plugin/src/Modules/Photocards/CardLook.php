<?php
/**
 * Colors and small choices of a template.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Photocards;

use Pressylo\Platform\Brand\AccentPalette;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Text is always readable on them.
 */
final readonly class CardLook {

	public const INK        = 0x0F172A;
	public const MUTED      = 0x475569;
	public const WHITE      = 0xFFFFFF;
	private const LEAST     = 4.5;
	private const DARK_PART = 0.62;

	/**
	 * A look.
	 *
	 * @param int    $color        Main color.
	 * @param string $corner       "date", "address", "text" or "none".
	 * @param bool   $shows_label  Whether the section is printed.
	 * @param bool   $shows_credit Whether the photographer is named.
	 * @param bool   $has_frame    Whether a line runs around the card.
	 * @param string $corner_text  Own words for the corner.
	 * @param bool   $has_logo_at_end Whether sign and name stand at the other side.
	 * @param bool   $has_text_above  Whether the headline stands above the photo.
	 * @param ?int   $ground       Own color behind the words.
	 */
	public function __construct(
		public int $color,
		public string $corner = 'date',
		public bool $shows_label = true,
		public bool $shows_credit = true,
		public bool $has_frame = false,
		public string $corner_text = '',
		public bool $has_logo_at_end = false,
		public bool $has_text_above = false,
		public ?int $ground = null,
	) {
	}

	/**
	 * White or black, whatever can be read better.
	 *
	 * @param int $ground Color below the text.
	 */
	public static function choose_ink( int $ground ): int {
		return AccentPalette::get_contrast( self::write( $ground ), '#ffffff' ) >= self::LEAST ? self::WHITE : self::INK;
	}

	/**
	 * The main color for text. When it cannot be read there, it is black or white.
	 *
	 * @param int $ground Color below the text.
	 */
	public function get_text_color( int $ground = self::WHITE ): int {
		return AccentPalette::get_contrast( self::write( $ground ), self::write( $this->color ) ) >= self::LEAST ? $this->color : self::choose_ink( $ground );
	}

	/**
	 * Color of small words on a ground.
	 *
	 * @param int $ground Color below the text.
	 */
	public static function choose_muted_ink( int $ground ): int {
		return AccentPalette::get_contrast( self::write( $ground ), self::write( self::MUTED ) ) >= self::LEAST ? self::MUTED : self::choose_ink( $ground );
	}

	/**
	 * A dark version of the main color, for areas below white text.
	 */
	public function get_dark_color(): int {
		$color = 0;
		foreach ( array( 16, 8, 0 ) as $shift ) {
			$color |= (int) ( ( ( $this->color >> $shift ) & 0xFF ) * self::DARK_PART ) << $shift;
		}
		return self::WHITE === self::choose_ink( $color ) ? $color : self::INK;
	}

	/**
	 * Reads a color.
	 *
	 * @param string $color E.g. "#b80000".
	 */
	public static function read( string $color ): int {
		return (int) hexdec( ltrim( $color, '#' ) );
	}

	/**
	 * Writes a color.
	 *
	 * @param int $color The color.
	 */
	private static function write( int $color ): string {
		return sprintf( '#%06x', $color );
	}
}
