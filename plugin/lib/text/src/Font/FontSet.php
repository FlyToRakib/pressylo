<?php
/**
 * Families of fonts, and which font draws a character.
 *
 * @package Pressylo\Text
 */

declare( strict_types=1 );

namespace Pressylo\Text\Font;

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The engine's exceptions are caught by its callers and never printed as HTML (decision record 0002).

use Pressylo\Text\TextException;
use Pressylo\Text\Layout\Unicode;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A family is a list of font files per weight, tried in order: the first
 * that has a character draws it. The bundled set covers Latin, Greek,
 * Cyrillic, Bengali and Arabic; any TrueType font can be added. Files are
 * read only when a character first needs them.
 */
final class FontSet {

	/**
	 * Font files per family and weight.
	 *
	 * @var array<string, array{regular: array<int, string>, bold: array<int, string>}>
	 */
	private array $families = array();

	/**
	 * Families as they were before a font was preferred.
	 *
	 * @var array<string, array{regular: array<int, string>, bold: array<int, string>}>
	 */
	private array $standard = array();

	/**
	 * What reads a font that is not a file, by its name.
	 *
	 * @var array<string, callable(): string>
	 */
	private array $readers = array();

	/**
	 * Fonts made, by file path.
	 *
	 * @var array<string, Font>
	 */
	private array $fonts = array();

	/**
	 * Files that could not be read, by path.
	 *
	 * @var array<string, true>
	 */
	private array $broken = array();

	/**
	 * Which font drew a code point last, by family, weight and code.
	 *
	 * @var array<string, Font>
	 */
	private array $memo = array();

	/**
	 * The fonts that come with the plugin.
	 *
	 * @return self
	 */
	public static function standard(): self {
		$dir = dirname( __DIR__, 2 ) . '/fonts/';
		$set = new self();
		$set->add_family(
			'sans',
			array( $dir . 'NotoSans-Regular.ttf', $dir . 'NotoSansBengali-Regular.ttf', $dir . 'NotoNaskhArabic-Regular.ttf' ),
			array( $dir . 'NotoSans-Bold.ttf', $dir . 'NotoSansBengali-Bold.ttf', $dir . 'NotoNaskhArabic-Bold.ttf' )
		);
		return $set;
	}

	/**
	 * Adds (or replaces) a family.
	 *
	 * @param string             $family  Name.
	 * @param array<int, string> $regular Font files, most wanted first.
	 * @param array<int, string> $bold    Bold files; the regular ones when empty.
	 * @return void
	 * @throws TextException When no file is given.
	 */
	public function add_family( string $family, array $regular, array $bold = array() ): void {
		if ( ! $regular ) {
			throw new TextException( 'A font family needs at least one font file.' );
		}
		$this->families[ $family ] = array(
			'regular' => array_values( $regular ),
			'bold'    => $bold ? array_values( $bold ) : array_values( $regular ),
		);
		$this->memo                = array();
	}

	/**
	 * Adds a font behind all others, for characters that they do not have.
	 *
	 * @param string             $name Any name.
	 * @param callable(): string $read Gives the bytes of a TrueType file. Called when the font is needed for the first time.
	 * @return void
	 */
	public function add_fallback( string $name, callable $read ): void {
		$this->readers[ $name ] = $read;
		foreach ( $this->families as $family => $files ) {
			$this->families[ $family ]['regular'][] = $name;
			$this->families[ $family ]['bold'][]    = $name;
		}
		$this->memo = array();
	}

	/**
	 * Puts fonts before those that a family has. Text that was drawn
	 * before keeps its font.
	 *
	 * @param array<int, string> $regular Names of added fonts or files, most wanted first.
	 * @param array<int, string> $bold    The same for bold text.
	 * @param string             $family  Family.
	 * @return void
	 */
	public function prefer( array $regular, array $bold, string $family = 'sans' ): void {
		$this->standard[ $family ] ??= $this->families[ $family ];
		$this->families[ $family ]   = array(
			'regular' => array_merge( $regular, $this->standard[ $family ]['regular'] ),
			'bold'    => array_merge( $bold, $this->standard[ $family ]['bold'] ),
		);
		$this->memo                  = array();
	}

	/**
	 * Characters of a text that no font of a family has.
	 *
	 * @param string $text   Text.
	 * @param string $family Family.
	 * @return array<int, string>
	 */
	public function find_missing( string $text, string $family = 'sans' ): array {
		$missing = array();
		foreach ( array_unique( Unicode::code_points( $text ) ) as $code ) {
			$is_invisible = $code < 0x21 || in_array( $code, array( 0xA0, 0xAD, 0x202F, 0xFEFF ), true ) || ( $code >= 0x2000 && $code <= 0x200F ) || ( $code >= 0x2028 && $code <= 0x202E ) || ( $code >= 0x2060 && $code <= 0x206F ) || ( $code >= 0xFE00 && $code <= 0xFE0F );
			if ( ! $is_invisible && ! $this->font_for( $code, $family, false )->file->has( $code ) ) {
				$missing[] = Unicode::utf8( array( $code ) );
			}
		}
		return $missing;
	}

	/**
	 * Whether a family is known.
	 *
	 * @param string $family Name.
	 * @return bool
	 */
	public function has_family( string $family ): bool {
		return isset( $this->families[ $family ] );
	}

	/**
	 * The font that draws a character: the first in the family that has
	 * it, else the family's first font (which draws its missing glyph).
	 *
	 * @param int    $code   Code point.
	 * @param string $family Family.
	 * @param bool   $bold   Bold.
	 * @return Font
	 * @throws TextException When the family has no usable font.
	 */
	public function font_for( int $code, string $family, bool $bold ): Font {
		$key = $family . ( $bold ? 'b' : 'r' ) . $code;
		if ( isset( $this->memo[ $key ] ) ) {
			return $this->memo[ $key ];
		}
		$files = $this->files( $family, $bold );
		$first = null;
		$found = null;
		foreach ( $files as $path ) {
			$font = $this->load( $path );
			if ( ! $font ) {
				continue;
			}
			$first ??= $font;
			if ( $font->file->has( $code ) ) {
				$found = $font;
				break;
			}
		}
		$found ??= $first;
		if ( ! $found ) {
			throw new TextException( 'No font of the family "' . $family . '" can be read.' );
		}
		if ( count( $this->memo ) < 50000 ) {
			$this->memo[ $key ] = $found;
		}
		return $found;
	}

	/**
	 * The family's first font (for its line metrics).
	 *
	 * @param string $family Family.
	 * @param bool   $bold   Bold.
	 * @return Font
	 */
	public function primary( string $family, bool $bold ): Font {
		return $this->font_for( 0x20, $family, $bold );
	}

	/**
	 * A family's files for a weight (falling back to "sans").
	 *
	 * @param string $family Family.
	 * @param bool   $bold   Bold.
	 * @return array<int, string>
	 * @throws TextException When neither the family nor "sans" is known.
	 */
	private function files( string $family, bool $bold ): array {
		$entry = $this->families[ $family ] ?? $this->families['sans'] ?? reset( $this->families );
		if ( ! $entry ) {
			throw new TextException( 'No fonts are registered.' );
		}
		return $entry[ $bold ? 'bold' : 'regular' ];
	}

	/**
	 * A font, read once.
	 *
	 * @param string $path File.
	 * @return Font|null
	 */
	private function load( string $path ): ?Font {
		if ( isset( $this->fonts[ $path ] ) ) {
			return $this->fonts[ $path ];
		}
		if ( isset( $this->broken[ $path ] ) ) {
			return null;
		}
		try {
			$font = new Font( isset( $this->readers[ $path ] ) ? new TrueType( ( $this->readers[ $path ] )() ) : TrueType::from_file( $path ), 'F' . ( count( $this->fonts ) + 1 ) );
		} catch ( TextException $e ) {
			$this->broken[ $path ] = true;
			return null;
		}
		$this->fonts[ $path ] = $font;
		return $font;
	}
}
