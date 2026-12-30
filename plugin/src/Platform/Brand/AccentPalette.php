<?php
/**
 * All shades of the color of a publication.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Brand;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Makes a color darker or lighter until everybody can read text on it
 * (WCAG 2.2, contrast of 4.5 to 1).
 */
final class AccentPalette {

	private const NEEDED_CONTRAST = 4.5;
	private const WHITE           = array( 255, 255, 255 );
	private const LIGHT_CARD      = array( 255, 255, 255 );
	private const DARK_CARD       = array( 30, 33, 40 );

	/**
	 * Our own colors, chosen by hand.
	 */
	private const STANDARD = array(
		'light' => array(
			'accent'        => '#b80000',
			'accent-hover'  => '#930000',
			'accent-text'   => '#b80000',
			'accent-subtle' => '#fdf0f0',
		),
		'dark'  => array(
			'accent'        => '#b80000',
			'accent-hover'  => '#930000',
			'accent-text'   => '#ff8a80',
			'accent-subtle' => '#3b1719',
		),
	);

	/**
	 * Values of the design tokens, for light and dark.
	 *
	 * @param string $color     E.g. "#b80000".
	 * @param string $dark_text Chosen color for text on dark pages, or empty.
	 * @return array{light: array<string, string>, dark: array<string, string>}
	 */
	public static function create( string $color, string $dark_text = '' ): array {
		if ( Brand::STANDARD_COLOR === strtolower( $color ) && '' === $dark_text ) {
			return self::STANDARD;
		}
		$chosen = self::read( $color );
		$button = self::change_until_readable( $chosen, self::WHITE, array( 0, 0, 0 ) );
		$subtle = self::mix( $chosen, self::WHITE, 0.92 );
		// Must be readable on a card and on its own light shade.
		$text      = self::change_until_readable( self::change_until_readable( $button, self::LIGHT_CARD, array( 0, 0, 0 ) ), $subtle, array( 0, 0, 0 ) );
		$dark_base = self::mix( $chosen, self::DARK_CARD, 0.72 );
		$on_dark   = '' !== $dark_text ? self::read( $dark_text ) : self::change_until_readable( self::change_until_readable( $chosen, self::DARK_CARD, self::WHITE ), $dark_base, self::WHITE );
		$shared    = array(
			'accent'       => self::write( $button ),
			'accent-hover' => self::write( self::mix( $button, array( 0, 0, 0 ), 0.15 ) ),
		);
		return array(
			'light' => $shared + array(
				'accent-text'   => self::write( $text ),
				'accent-subtle' => self::write( $subtle ),
			),
			'dark'  => $shared + array(
				'accent-text'   => self::write( $on_dark ),
				'accent-subtle' => self::write( $dark_base ),
			),
		);
	}

	/**
	 * Colors as rules for CSS, for light and dark screens.
	 *
	 * @param string $color     Color of the publication.
	 * @param string $dark_text Chosen color for text on dark pages, or empty.
	 */
	public static function write_css( string $color, string $dark_text ): string {
		$palette = self::create( $color, $dark_text );
		return ':root{' . self::write_rules( $palette['light'] ) . '}:root[data-color-mode="dark"]{' . self::write_rules( $palette['dark'] ) . '}';
	}

	/**
	 * Rules for light or dark.
	 *
	 * @param array<string, string> $colors Colors by name.
	 */
	private static function write_rules( array $colors ): string {
		$rules = '';
		foreach ( $colors as $name => $color ) {
			$rules .= "--pressylo-{$name}:{$color};";
		}
		return $rules;
	}

	/**
	 * How well text can be read, from 1 to 21.
	 *
	 * @param string $color      Color of the text.
	 * @param string $background Color behind it.
	 */
	public static function get_contrast( string $color, string $background ): float {
		return self::compare( self::read( $color ), self::read( $background ) );
	}

	/**
	 * Moves a color step by step.
	 *
	 * @param array{int, int, int} $color      Red, green and blue.
	 * @param array{int, int, int} $background What stands behind or on it.
	 * @param array{int, int, int} $target     Black or white.
	 * @return array{int, int, int}
	 */
	private static function change_until_readable( array $color, array $background, array $target ): array {
		for ( $step = 0; $step <= 20; $step++ ) {
			$changed = self::mix( $color, $target, $step / 20 );
			if ( self::compare( $changed, $background ) >= self::NEEDED_CONTRAST ) {
				return $changed;
			}
		}
		return $target;
	}

	/**
	 * Contrast of two colors.
	 *
	 * @param array{int, int, int} $one   Red, green and blue.
	 * @param array{int, int, int} $other Red, green and blue.
	 */
	private static function compare( array $one, array $other ): float {
		$lights = array( self::get_light( $one ), self::get_light( $other ) );
		return ( max( $lights ) + 0.05 ) / ( min( $lights ) + 0.05 );
	}

	/**
	 * How bright a color looks, from 0 to 1.
	 *
	 * @param array{int, int, int} $color Red, green and blue.
	 */
	private static function get_light( array $color ): float {
		$parts = array_map(
			static fn( int $part ): float => $part / 255 <= 0.04045 ? $part / 255 / 12.92 : ( ( $part / 255 + 0.055 ) / 1.055 ) ** 2.4,
			$color
		);
		return 0.2126 * $parts[0] + 0.7152 * $parts[1] + 0.0722 * $parts[2];
	}

	/**
	 * A color between two others.
	 *
	 * @param array{int, int, int} $color  Red, green and blue.
	 * @param array{int, int, int} $target Red, green and blue.
	 * @param float                $share  0 for the first, 1 for the second.
	 * @return array{int, int, int}
	 */
	private static function mix( array $color, array $target, float $share ): array {
		return array(
			(int) round( $color[0] + ( $target[0] - $color[0] ) * $share ),
			(int) round( $color[1] + ( $target[1] - $color[1] ) * $share ),
			(int) round( $color[2] + ( $target[2] - $color[2] ) * $share ),
		);
	}

	/**
	 * Reads "#B80000". Anything else becomes the red of Pressylo.
	 *
	 * @param string $color The text.
	 * @return array{int, int, int}
	 */
	private static function read( string $color ): array {
		$color = 1 === preg_match( '/^#[0-9A-Fa-f]{6}$/D', $color ) ? $color : Brand::STANDARD_COLOR;
		return array( (int) hexdec( substr( $color, 1, 2 ) ), (int) hexdec( substr( $color, 3, 2 ) ), (int) hexdec( substr( $color, 5, 2 ) ) );
	}

	/**
	 * Writes "#b80000".
	 *
	 * @param array{int, int, int} $color Red, green and blue.
	 */
	private static function write( array $color ): string {
		return sprintf( '#%02x%02x%02x', ...$color );
	}
}
