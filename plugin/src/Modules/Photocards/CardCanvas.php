<?php
/**
 * The picture of a photocard.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Photocards;

use Closure;
use GdImage;
use Pressylo\Text\Drawing\TextPainter;
use Pressylo\Text\Font\FontSet;
use Pressylo\Text\Layout\Fitter;
use Pressylo\Text\Layout\Style;
use Pressylo\Text\Layout\Typesetter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One unit is a pixel on a card of 1080. For right-to-left texts everything
 * stands on the other side.
 */
final class CardCanvas {

	private const LINE_HEIGHT = 1.28;

	/**
	 * The picture.
	 *
	 * @var GdImage
	 */
	public readonly GdImage $image;

	/**
	 * Pixels of one unit.
	 *
	 * @var float
	 */
	public readonly float $unit;

	/**
	 * Breaks lines.
	 *
	 * @var Typesetter
	 */
	private readonly Typesetter $typesetter;

	/**
	 * An empty card.
	 *
	 * @param int<1, max> $width   Width in pixels.
	 * @param int<1, max> $height  Height in pixels.
	 * @param bool        $is_rtl  Whether texts run from right to left.
	 * @param FontSet     $fonts   Fonts.
	 * @param TextPainter $painter Paints letters.
	 * @throws CardException When there is no memory for it.
	 */
	public function __construct( public readonly int $width, public readonly int $height, public readonly bool $is_rtl, FontSet $fonts, private readonly TextPainter $painter ) {
		$image = imagecreatetruecolor( $width, $height );
		if ( ! $image ) {
			throw new CardException( 'no_library' );
		}
		$this->image      = $image;
		$this->unit       = min( $width, $height ) / 1080;
		$this->typesetter = new Typesetter( $fonts );
	}

	/**
	 * A colored area.
	 *
	 * @param float $x      Start edge.
	 * @param float $y      Top edge.
	 * @param float $width  Its width.
	 * @param float $height Its height.
	 * @param int   $color  E.g. 0xB80000.
	 * @param float $alpha  1 is solid.
	 */
	public function fill( float $x, float $y, float $width, float $height, int $color, float $alpha = 1.0 ): void {
		$left = $this->mirror( $x, $width );
		imagefilledrectangle( $this->image, (int) round( $left ), (int) round( $y ), (int) round( $left + $width ) - 1, (int) round( $y + $height ) - 1, ( (int) round( 127 * ( 1 - $alpha ) ) << 24 ) | $color );
	}

	/**
	 * Draws something that lets the ground through.
	 *
	 * @param int     $percent 100 is solid.
	 * @param Closure $draw    Draws it.
	 */
	public function blend( int $percent, Closure $draw ): void {
		$before = imagecreatetruecolor( $this->width, $this->height );
		if ( $before ) {
			imagecopy( $before, $this->image, 0, 0, 0, 0, $this->width, $this->height );
			$draw();
			imagecopymerge( $this->image, $before, 0, 0, 0, 0, $this->width, $this->height, 100 - $percent );
		}
	}

	/**
	 * A photo that fills an area. The important part stays inside.
	 *
	 * @param CardPhoto|null $photo  The photo.
	 * @param float          $x      Start edge.
	 * @param float          $y      Top edge.
	 * @param float          $width  Width of the area.
	 * @param float          $height Height of the area.
	 * @return bool False when it could not be opened.
	 */
	public function place_photo( ?CardPhoto $photo, float $x, float $y, float $width, float $height ): bool {
		$source = $photo?->open( (int) $width, (int) $height );
		if ( ! $source || ! $photo ) {
			return false;
		}
		$this->copy( $this->image, $source, $photo, (int) round( $this->mirror( $x, $width ) ), (int) round( $y ), max( 1, (int) ceil( $width ) ), max( 1, (int) ceil( $height ) ) );
		return true;
	}

	/**
	 * A round portrait.
	 *
	 * @param CardPhoto|null $photo The photo.
	 * @param float          $x     Start edge.
	 * @param float          $y     Top edge.
	 * @param float          $width Its width and height.
	 * @return bool False when it could not be opened.
	 */
	public function place_portrait( ?CardPhoto $photo, float $x, float $y, float $width ): bool {
		$size   = max( 1, (int) round( $width ) );
		$source = $photo?->open( $size, $size );
		$small  = $source ? imagecreatetruecolor( $size, $size ) : false;
		if ( ! $source || ! $photo || ! $small ) {
			return false;
		}
		$this->copy( $small, $source, $photo, 0, 0, $size, $size );
		$left   = (int) round( $this->mirror( $x, $size ) );
		$top    = (int) round( $y );
		$middle = ( $size - 1 ) / 2;
		imagealphablending( $this->image, true );
		for ( $row = 0; $row < $size; $row++ ) {
			for ( $column = 0; $column < $size; $column++ ) {
				$inside = min( 1.0, max( 0.0, $size / 2 - hypot( $column - $middle, $row - $middle ) ) );
				if ( $inside > 0 ) {
					imagesetpixel( $this->image, $left + $column, $top + $row, ( ( 127 - (int) round( 127 * $inside ) ) << 24 ) | (int) imagecolorat( $small, $column, $row ) );
				}
			}
		}
		return true;
	}

	/**
	 * Copies the part of a photo that fills an area.
	 *
	 * @param GdImage     $target Where to.
	 * @param GdImage     $source The photo.
	 * @param CardPhoto   $photo  Knows the important part.
	 * @param int         $x      Left edge.
	 * @param int         $y      Top edge.
	 * @param int<1, max> $width  Width of the area.
	 * @param int<1, max> $height Height of the area.
	 */
	private function copy( GdImage $target, GdImage $source, CardPhoto $photo, int $x, int $y, int $width, int $height ): void {
		$scale = min( imagesx( $source ) / $width, imagesy( $source ) / $height );
		$left  = self::choose_start( imagesx( $source ), $width * $scale, $photo->focal_x );
		$top   = self::choose_start( imagesy( $source ), $height * $scale, $photo->focal_y );
		imagecopyresampled( $target, $source, $x, $y, $left, $top, $width, $height, max( 1, (int) ( $width * $scale ) ), max( 1, (int) ( $height * $scale ) ) );
	}

	/**
	 * Where the part begins.
	 *
	 * @param int   $whole Length of the photo.
	 * @param float $part  Length of the part.
	 * @param int   $focus The important place in percent.
	 */
	private static function choose_start( int $whole, float $part, int $focus ): int {
		return (int) max( 0, min( $whole - $part, $whole * $focus / 100 - $part / 2 ) );
	}

	/**
	 * Darker from one row on, with full strength from a second row on.
	 *
	 * @param float $from     Where it begins.
	 * @param float $to       Where it is strong.
	 * @param int   $color    Its color.
	 * @param float $strength 1 is solid.
	 */
	public function shade( float $from, float $to, int $color, float $strength ): void {
		imagealphablending( $this->image, true );
		for ( $row = max( 0, (int) $from ); $row < $this->height; $row++ ) {
			$alpha = 127 - (int) ( 127 * $strength * min( 1, ( $row - $from ) / max( 1, $to - $from ) ) );
			imagefilledrectangle( $this->image, 0, $row, $this->width, $row, ( $alpha << 24 ) | $color );
		}
	}

	/**
	 * Text in the largest size that fits.
	 *
	 * @param string             $text    The text.
	 * @param float              $width   Width of the area.
	 * @param float              $height  Height of the area.
	 * @param int                $most    Most lines.
	 * @param array{int, int}    $sizes   Smallest and largest size in units.
	 * @param int                $color   Its color.
	 * @param bool               $is_bold Whether it is bold.
	 * @param array<string, int> $marked  Colors of single words.
	 * @return CardText|null Null when it is too long.
	 */
	public function fit( string $text, float $width, float $height, int $most, array $sizes, int $color, bool $is_bold = true, array $marked = array() ): ?CardText {
		$style = Style::make(
			array(
				'bold'        => $is_bold,
				'color'       => $color,
				'line_height' => self::LINE_HEIGHT,
			)
		);
		$lines = Fitter::fit( $this->typesetter, $text, $style, $width, $height, $most, max( 6, (int) ( $sizes[0] * $this->unit ) ), max( 6, (int) ( $sizes[1] * $this->unit ) ), $this->is_rtl ? 'right' : 'left', $marked );
		return null === $lines ? null : new CardText( $lines, $width );
	}

	/**
	 * The same for small texts. Too long ones lose their last words.
	 *
	 * @param string          $text    The text.
	 * @param float           $width   Width of the area.
	 * @param int             $most    Most lines.
	 * @param array{int, int} $sizes   Smallest and largest size in units.
	 * @param int             $color   Its color.
	 * @param bool            $is_bold Whether it is bold.
	 */
	public function shorten( string $text, float $width, int $most, array $sizes, int $color, bool $is_bold = true ): CardText {
		$height = $most * ( $sizes[1] + 2 ) * self::LINE_HEIGHT * $this->unit * 1.2;
		$words  = preg_split( '/\s+/u', trim( $text ), -1, PREG_SPLIT_NO_EMPTY );
		$words  = is_array( $words ) ? $words : array();
		$fitted = $this->fit( implode( ' ', $words ), $width, $height, $most, $sizes, $color, $is_bold );
		for ( $left = count( $words ) - 1; ! $fitted && $left > 0; $left-- ) {
			array_pop( $words );
			$fitted = $this->fit( implode( ' ', $words ) . '…', $width, $height, $most, $sizes, $color, $is_bold );
		}
		return $fitted ?? new CardText( array(), $width );
	}

	/**
	 * Paints text.
	 *
	 * @param CardText $text The text.
	 * @param float    $x    Start edge.
	 * @param float    $y    Top edge.
	 * @return float Bottom edge.
	 */
	public function write( CardText $text, float $x, float $y ): float {
		return $this->painter->paint_lines( $this->image, $text->lines, $this->mirror( $x, $text->width ), $y );
	}

	/**
	 * Words on a colored area.
	 *
	 * @param string $text   The words.
	 * @param float  $x      Start edge.
	 * @param float  $y      Top edge.
	 * @param int    $ground Color of the area.
	 * @param int    $color  Color of the words.
	 * @param int    $size   Size in units.
	 * @return float Bottom edge.
	 */
	public function write_label( string $text, float $x, float $y, int $ground, int $color, int $size = 34 ): float {
		$unit   = $this->unit;
		$width  = $this->shorten( $text, $this->width - 200 * $unit, 1, array( $size, $size ), $color )->ink_width + 2;
		$fitted = $this->shorten( $text, $width, 1, array( $size, $size ), $color );
		$this->fill( $x, $y, $width + 44 * $unit, $fitted->height + 14 * $unit, $ground );
		$this->write( $fitted, $x + 22 * $unit, $y + 7 * $unit );
		return $y + $fitted->height + 14 * $unit;
	}

	/**
	 * Left edge of something.
	 *
	 * @param float $x     Start edge.
	 * @param float $width Its width.
	 */
	private function mirror( float $x, float $width ): float {
		return $this->is_rtl ? $this->width - $x - $width : $x;
	}
}
