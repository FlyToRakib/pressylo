<?php
/**
 * Draws photocards.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Photocards;

use Pressylo\Platform\Brand\Brand;
use Pressylo\Platform\Brand\DateLine;
use Pressylo\Text\Drawing\TextPainter;
use Pressylo\Text\Font\FontSet;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One method for each design. The same drawing serves the preview.
 */
final class CardPainter {

	private const MARGIN   = 60;
	private const HEADLINE = array( 44, 96 );

	/**
	 * Fonts that come with the plugin.
	 *
	 * @var FontSet|null
	 */
	private ?FontSet $fonts = null;

	/**
	 * Remembers the shapes of letters.
	 *
	 * @var TextPainter|null
	 */
	private ?TextPainter $painter = null;

	/**
	 * What is needed.
	 *
	 * @param Brand $brand Name and signs of the newspaper.
	 */
	public function __construct( private readonly Brand $brand ) {
	}

	/**
	 * Whether this server can draw.
	 */
	public static function can_draw(): bool {
		return function_exists( 'imagecreatetruecolor' ) && function_exists( 'imagejpeg' ) && function_exists( 'imagepng' );
	}

	/**
	 * Draws a card.
	 *
	 * @param CardDesign  $design  What stands where.
	 * @param CardSize    $size    Its size.
	 * @param CardLook    $look    Its colors.
	 * @param CardContent $content Its words and photos.
	 * @param float       $scale   Smaller than 1 for a preview.
	 * @return array{bytes: string, type: string} "type" is "jpg" or "png".
	 * @throws CardException When it cannot be drawn.
	 */
	public function draw( CardDesign $design, CardSize $size, CardLook $look, CardContent $content, float $scale = 1.0 ): array {
		if ( ! self::can_draw() ) {
			throw new CardException( 'no_library' );
		}
		wp_raise_memory_limit( 'image' );
		$this->fonts   ??= FontSet::standard();
		$this->painter ??= new TextPainter();
		if ( $this->fonts->find_missing( $content->get_words() ) ) {
			throw new CardException( 'letters_missing' );
		}
		$canvas    = new CardCanvas( max( 1, (int) round( $size->get_width() * $scale ) ), max( 1, (int) round( $size->get_height() * $scale ) ), $content->is_rtl, $this->fonts, $this->painter );
		$has_photo = match ( $design ) {
			CardDesign::Standard, CardDesign::TwoPhotos => $this->draw_standard( $canvas, $look, $content, CardDesign::TwoPhotos === $design ),
			CardDesign::Breaking, CardDesign::Live, CardDesign::Coverage => $this->draw_on_photo( $canvas, $look, $content, $design ),
			CardDesign::Quote      => $this->draw_quote( $canvas, $look, $content ),
			CardDesign::Opinion    => $this->draw_opinion( $canvas, $look, $content ),
			CardDesign::Number     => $this->draw_number( $canvas, $look, $content ),
			CardDesign::NoPhoto    => $this->draw_words( $canvas, $look, $content ),
			CardDesign::TopStories => $this->draw_list( $canvas, $look, $content ),
		};
		if ( $look->has_frame ) {
			$this->draw_frame( $canvas, $look->color );
		}
		if ( ! $content->is_public ) {
			$canvas->write_label( _x( 'Not published', 'on a photocard', 'pressylo' ), self::MARGIN * $canvas->unit, $canvas->height * 0.42, CardLook::INK, CardLook::WHITE, 56 );
		}
		return $this->write_file( $canvas, $has_photo );
	}

	/**
	 * Photo above, words below. A wide card has them side by side.
	 *
	 * @param CardCanvas  $canvas  The card.
	 * @param CardLook    $look    Its colors.
	 * @param CardContent $content Its content.
	 * @param bool        $has_two Whether two photos stand side by side.
	 * @return bool Whether it has a photo.
	 */
	private function draw_standard( CardCanvas $canvas, CardLook $look, CardContent $content, bool $has_two ): bool {
		$unit    = $canvas->unit;
		$margin  = self::MARGIN * $unit;
		$is_wide = $canvas->width > $canvas->height;
		$canvas->fill( 0, 0, $canvas->width, $canvas->height, CardLook::WHITE );
		$width  = $is_wide ? $canvas->width * 0.5 : (float) $canvas->width;
		$height = $is_wide ? (float) $canvas->height : $canvas->height * 0.55;
		$x      = $is_wide ? $canvas->width * 0.5 : 0.0;
		$half   = $width / 2 - 4 * $unit;
		$placed = $has_two && $content->second_photo
			? $canvas->place_photo( $content->photo, $x, 0, $half, $height ) && $canvas->place_photo( $content->second_photo, $x + $width - $half, 0, $half, $height )
			: $canvas->place_photo( $content->photo, $x, 0, $width, $height );
		if ( ! $placed ) {
			return $this->draw_words( $canvas, $look, $content );
		}
		$this->draw_watermark( $canvas, $x, 0, $width, $height - 50 * $unit );
		$this->write_credit( $canvas, $look, $content, $x, $height, $width );
		$bottom = $this->write_footer( $canvas, $look, $content, CardLook::INK, CardLook::MUTED, false, $is_wide ? $width : (float) $canvas->width );
		$inner  = ( $is_wide ? $width : $canvas->width ) - 2 * $margin;
		$top    = $is_wide ? $margin : $height + 24 * $unit;
		if ( $look->shows_label && '' !== $content->label ) {
			$top = $canvas->write_label( $content->label, $margin, $is_wide ? $margin : $height - 32 * $unit, $look->color, CardLook::choose_ink( $look->color ) );
		}
		$this->write_headline( $canvas, $content, $margin, $top + 24 * $unit, $inner, $bottom - $top - 48 * $unit, $is_wide ? 6 : 4, CardLook::INK, $look->get_text_color() );
		return true;
	}

	/**
	 * Words on a photo that gets darker below.
	 *
	 * @param CardCanvas  $canvas  The card.
	 * @param CardLook    $look    Its colors.
	 * @param CardContent $content Its content.
	 * @param CardDesign  $design  Breaking, live or coverage.
	 * @return bool Whether it has a photo.
	 */
	private function draw_on_photo( CardCanvas $canvas, CardLook $look, CardContent $content, CardDesign $design ): bool {
		$unit   = $canvas->unit;
		$margin = self::MARGIN * $unit;
		$dark   = CardDesign::Breaking === $design ? $look->get_dark_color() : CardLook::INK;
		$canvas->fill( 0, 0, $canvas->width, $canvas->height, $dark );
		$placed = $canvas->place_photo( $content->photo, 0, 0, $canvas->width, $canvas->height );
		$bottom = $canvas->height - 118 * $unit;
		$text   = $this->fit_headline( $canvas, $content, $canvas->width - 2 * $margin, $canvas->height * 0.44, 4, CardLook::WHITE, CardLook::WHITE );
		$top    = $placed ? $bottom - 45 * $unit - $text->height : ( $canvas->height - $text->height ) / 2;
		if ( $placed ) {
			$this->draw_watermark( $canvas, 0, 60 * $unit, $canvas->width, $top - 250 * $unit );
			$canvas->shade( $top - 330 * $unit, $top - 40 * $unit, $dark, 0.92 );
			$this->write_credit( $canvas, $look, $content, 0, 34 * $unit + 20 * $unit, $canvas->width );
		}
		$this->write_footer( $canvas, $look, $content, CardLook::WHITE, 0xE2E8F0, true );
		$label = '' === $design->get_mark() ? $content->label : $design->get_mark();
		if ( '' !== $label ) {
			$ground = CardDesign::Breaking === $design ? CardLook::WHITE : $look->color;
			$canvas->write_label( $label, $margin, $top - 95 * $unit, $ground, CardDesign::Breaking === $design ? $look->get_text_color() : CardLook::choose_ink( $ground ), 44 );
		}
		$canvas->write( $text, $margin, $top );
		return $placed;
	}

	/**
	 * What somebody said.
	 *
	 * @param CardCanvas  $canvas  The card.
	 * @param CardLook    $look    Its colors.
	 * @param CardContent $content Its content.
	 * @return bool Whether it has a photo.
	 * @throws CardException Without a quote.
	 */
	private function draw_quote( CardCanvas $canvas, CardLook $look, CardContent $content ): bool {
		if ( '' === $content->headline || '' === $content->person_name ) {
			throw new CardException( 'quote_missing' );
		}
		$unit   = $canvas->unit;
		$margin = self::MARGIN * $unit;
		$inner  = $canvas->width - 2 * $margin;
		$canvas->fill( 0, 0, $canvas->width, $canvas->height, 0xFBF4EA );
		$canvas->fill( 0, 0, $canvas->width, 14 * $unit, $look->color );
		$bottom = $this->write_footer( $canvas, $look, $content, CardLook::INK, CardLook::MUTED, false );
		$size   = ( $canvas->width > $canvas->height ? 130 : 190 ) * $unit;
		$person = $bottom - 45 * $unit - $size;
		$placed = $canvas->place_portrait( $content->portrait, $margin, $person, $size );
		$x      = $margin + ( $placed ? $size + 34 * $unit : 0 );
		$next   = $canvas->write( $canvas->shorten( $content->person_name, $canvas->width - $x - $margin, 1, array( 30, 44 ), CardLook::INK ), $x, $person + $size * 0.2 );
		if ( '' !== $content->person_role ) {
			$canvas->write( $canvas->shorten( $content->person_role, $canvas->width - $x - $margin, 1, array( 24, 32 ), CardLook::MUTED, false ), $x, $next + 4 * $unit );
		}
		$canvas->write( $canvas->shorten( '“', $inner, 1, array( 200, 240 ), $look->get_text_color() ), $margin - 8 * $unit, 10 * $unit );
		$top = ( $canvas->width > $canvas->height ? 150 : 210 ) * $unit;
		$this->write_headline( $canvas, $content, $margin, $top, $inner, $person - $top - 40 * $unit, 6, CardLook::INK, $look->get_text_color() );
		return $placed;
	}

	/**
	 * An opinion with the face of its author.
	 *
	 * @param CardCanvas  $canvas  The card.
	 * @param CardLook    $look    Its colors.
	 * @param CardContent $content Its content.
	 * @return bool Whether it has a photo.
	 */
	private function draw_opinion( CardCanvas $canvas, CardLook $look, CardContent $content ): bool {
		$unit    = $canvas->unit;
		$margin  = self::MARGIN * $unit;
		$is_wide = $canvas->width > $canvas->height;
		$size    = min( $canvas->width, $canvas->height ) * 0.46;
		$canvas->fill( 0, 0, $canvas->width, $canvas->height, 0x10263B );
		$placed = $canvas->place_portrait( $content->portrait, $canvas->width - $size - $margin, $margin, $size );
		$bottom = $this->write_footer( $canvas, $look, $content, CardLook::WHITE, 0xC5D3E0, true );
		$next   = $canvas->write_label( CardDesign::Opinion->get_mark(), $margin, $margin, CardLook::WHITE, 0x10263B );
		$beside = $canvas->width - 2 * $margin - ( $placed ? $size + $margin : 0 );
		if ( '' !== $content->person_name ) {
			$next = $canvas->write( $canvas->shorten( $content->person_name, $beside, 2, array( 30, 48 ), CardLook::WHITE ), $margin, $next + 50 * $unit );
		}
		if ( '' !== $content->person_role ) {
			$next = $canvas->write( $canvas->shorten( $content->person_role, $beside, 1, array( 24, 32 ), 0xC5D3E0, false ), $margin, $next );
		}
		$from = $is_wide || ! $placed ? $next + 20 * $unit : max( $next + 30 * $unit, $margin + $size + 40 * $unit );
		$this->write_headline( $canvas, $content, $margin, $from, $is_wide ? $beside : $canvas->width - 2 * $margin, $bottom - $from - 40 * $unit, 4, CardLook::WHITE, CardLook::WHITE );
		return $placed;
	}

	/**
	 * A large number and what it means.
	 *
	 * @param CardCanvas  $canvas  The card.
	 * @param CardLook    $look    Its colors.
	 * @param CardContent $content Its content.
	 * @return bool Whether it has a photo.
	 * @throws CardException Without a number.
	 */
	private function draw_number( CardCanvas $canvas, CardLook $look, CardContent $content ): bool {
		if ( '' === $content->number ) {
			throw new CardException( 'number_missing' );
		}
		$unit   = $canvas->unit;
		$margin = self::MARGIN * $unit;
		$inner  = $canvas->width - 2 * $margin;
		$ink    = CardLook::choose_ink( $look->color );
		$canvas->fill( 0, 0, $canvas->width, $canvas->height, $look->color );
		$bottom = $this->write_footer( $canvas, $look, $content, $ink, $ink, CardLook::WHITE === $ink );
		$top    = $canvas->write_label( CardDesign::Number->get_mark(), $margin, $margin, $ink, $look->color );
		$number = $canvas->fit( $content->number, $inner, $canvas->height * 0.32, 1, array( 60, 230 ), $ink );
		$text   = $canvas->fit( '' === $content->text ? $content->headline : $content->text, $inner, $canvas->height * 0.32, 5, array( 34, 60 ), $ink, false );
		if ( ! $number || ! $text ) {
			throw new CardException( 'headline_too_long' );
		}
		$y = $top + ( $bottom - $top - $number->height - 10 * $unit - $text->height ) / 2;
		$y = $canvas->write( $number, $margin, $y ) + 10 * $unit;
		$canvas->write( $text, $margin, $y );
		return false;
	}

	/**
	 * Only words, large.
	 *
	 * @param CardCanvas  $canvas  The card.
	 * @param CardLook    $look    Its colors.
	 * @param CardContent $content Its content.
	 * @return bool Whether it has a photo.
	 */
	private function draw_words( CardCanvas $canvas, CardLook $look, CardContent $content ): bool {
		$unit   = $canvas->unit;
		$margin = self::MARGIN * $unit;
		$canvas->fill( 0, 0, $canvas->width, $canvas->height, CardLook::WHITE );
		$canvas->fill( 0, 0, $canvas->width, 14 * $unit, $look->color );
		$bottom = $this->write_footer( $canvas, $look, $content, CardLook::INK, CardLook::MUTED, false );
		$top    = 14 * $unit + $margin;
		if ( $look->shows_label && '' !== $content->label ) {
			$top = $canvas->write_label( $content->label, $margin, $top, $look->color, CardLook::choose_ink( $look->color ) );
		}
		$this->write_headline( $canvas, $content, $margin, $top + 30 * $unit, $canvas->width - 2 * $margin, $bottom - $top - 60 * $unit, 7, CardLook::INK, $look->get_text_color(), array( 44, 120 ) );
		return false;
	}

	/**
	 * A list of headlines.
	 *
	 * @param CardCanvas  $canvas  The card.
	 * @param CardLook    $look    Its colors.
	 * @param CardContent $content Its content.
	 * @return bool Whether it has a photo.
	 * @throws CardException Without headlines.
	 */
	private function draw_list( CardCanvas $canvas, CardLook $look, CardContent $content ): bool {
		if ( ! $content->headlines ) {
			throw new CardException( 'articles_missing' );
		}
		$unit   = $canvas->unit;
		$margin = self::MARGIN * $unit;
		$canvas->fill( 0, 0, $canvas->width, $canvas->height, CardLook::WHITE );
		$canvas->fill( 0, 0, $canvas->width, 14 * $unit, $look->color );
		$bottom = $this->write_footer( $canvas, $look, $content, CardLook::INK, CardLook::MUTED, false );
		$title  = $canvas->shorten( $content->headline, $canvas->width - 2 * $margin, 1, array( 44, 72 ), $look->get_text_color() );
		$top    = $canvas->write( $title, $margin, 14 * $unit + $margin * 0.7 ) + 10 * $unit;
		$row    = ( $bottom - $top - 24 * $unit ) / count( $content->headlines );
		$start  = 90 * $unit;
		foreach ( $content->headlines as $place => $headline ) {
			$y = $top + $place * $row;
			$canvas->fill( $margin, $y, $canvas->width - 2 * $margin, max( 1, 2 * $unit ), 0xCBD5E1 );
			$number = $canvas->shorten( DateLine::write_digits( (string) ( $place + 1 ) ), $start, 1, array( 44, 60 ), $look->get_text_color() );
			$text   = $canvas->fit( $headline, $canvas->width - 2 * $margin - $start, $row - 20 * $unit, 3, array( 24, 48 ), CardLook::INK ) ?? $canvas->shorten( $headline, $canvas->width - 2 * $margin - $start, 2, array( 24, 28 ), CardLook::INK );
			$canvas->write( $number, $margin, $y + ( $row - $number->height ) / 2 );
			$canvas->write( $text, $margin + $start, $y + ( $row - $text->height ) / 2 );
		}
		return false;
	}

	/**
	 * The headline in the middle of an area.
	 *
	 * @param CardCanvas      $canvas  The card.
	 * @param CardContent     $content Its content.
	 * @param float           $x       Start edge.
	 * @param float           $y       Top edge.
	 * @param float           $width   Width of the area.
	 * @param float           $height  Height of the area.
	 * @param int             $most    Most lines.
	 * @param int             $color   Its color.
	 * @param int             $marked  Color of marked words.
	 * @param array{int, int} $sizes   Smallest and largest size.
	 */
	private function write_headline( CardCanvas $canvas, CardContent $content, float $x, float $y, float $width, float $height, int $most, int $color, int $marked, array $sizes = self::HEADLINE ): void {
		$text = $this->fit_headline( $canvas, $content, $width, $height, $most, $color, $marked, $sizes );
		$canvas->write( $text, $x, $y + ( $height - $text->height ) / 2 );
	}

	/**
	 * The headline in the largest size.
	 *
	 * @param CardCanvas      $canvas  The card.
	 * @param CardContent     $content Its content.
	 * @param float           $width   Width of the area.
	 * @param float           $height  Height of the area.
	 * @param int             $most    Most lines.
	 * @param int             $color   Its color.
	 * @param int             $marked  Color of marked words.
	 * @param array{int, int} $sizes   Smallest and largest size.
	 * @throws CardException When it is too long.
	 */
	private function fit_headline( CardCanvas $canvas, CardContent $content, float $width, float $height, int $most, int $color, int $marked, array $sizes = self::HEADLINE ): CardText {
		return $canvas->fit( $content->headline, $width, $height, $most, $sizes, $color, true, array_fill_keys( $content->marked_words, $marked ) ) ?? throw new CardException( 'headline_too_long' );
	}

	/**
	 * Sign and name of the newspaper, and the date or who pays.
	 *
	 * @param CardCanvas  $canvas  The card.
	 * @param CardLook    $look    Its colors.
	 * @param CardContent $content Its content.
	 * @param int         $color   Color of the name.
	 * @param int         $muted   Color of the date.
	 * @param bool        $is_dark Whether the ground is dark.
	 * @param float       $width   Width of the line. 0 for the whole card.
	 * @return float Its top edge.
	 */
	private function write_footer( CardCanvas $canvas, CardLook $look, CardContent $content, int $color, int $muted, bool $is_dark, float $width = 0.0 ): float {
		$unit   = $canvas->unit;
		$margin = self::MARGIN * $unit;
		$width  = $width > 0 ? $width : (float) $canvas->width;
		$size   = 58 * $unit;
		$top    = $canvas->height - $margin - $size;
		$ids    = $this->brand->get_picture_ids();
		$sign   = $ids['mark'] ? $ids['mark'] : $ids['site_icon'];
		if ( ! $sign || ! $canvas->place_photo( new CardPhoto( $sign ), $margin, $top, $size, $size ) ) {
			$ground = $is_dark ? CardLook::WHITE : $look->color;
			$canvas->fill( $margin, $top, $size, $size, $ground );
			$letter = $canvas->shorten( $this->brand->get_initial(), $size, 1, array( 34, 34 ), $is_dark ? $look->get_text_color() : CardLook::choose_ink( $look->color ) );
			$canvas->write( $letter, $margin + ( $size - $letter->ink_width ) / 2, $top + ( $size - $letter->height ) / 2 );
		}
		$corner = match ( $look->corner ) {
			'date'    => $content->date,
			'address' => (string) preg_replace( '/^www\./', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) ),
			default   => '',
		};
		// The narrow half of a wide card has no place for it.
		$right = '' === $content->sponsor ? ( $width === (float) $canvas->width ? $corner : '' ) : $content->sponsor;
		$start = $margin + $size + 18 * $unit;
		$space = $width - $start - $margin;
		$name  = $canvas->shorten( $this->brand->get_name(), '' === $right ? $space : $space * 0.55, 1, array( 26, 38 ), $color );
		$canvas->write( $name, $start, $top + ( $size - $name->height ) / 2 );
		if ( '' !== $right ) {
			$text = $canvas->shorten( $right, $space * 0.43, 1, array( 20, 28 ), $muted, false );
			$canvas->write( $text, $width - $margin - $text->ink_width, $top + ( $size - $text->height ) / 2 );
		}
		return $top;
	}

	/**
	 * Who took the photo, small in its corner.
	 *
	 * @param CardCanvas  $canvas  The card.
	 * @param CardLook    $look    Its colors.
	 * @param CardContent $content Its content.
	 * @param float       $x       Start edge of the photo.
	 * @param float       $bottom  Bottom edge of the line.
	 * @param float       $width   Width of the photo.
	 */
	private function write_credit( CardCanvas $canvas, CardLook $look, CardContent $content, float $x, float $bottom, float $width ): void {
		$credit = (string) $content->photo?->credit;
		if ( '' === $credit || ! $look->shows_credit ) {
			return;
		}
		$unit = $canvas->unit;
		$text = $canvas->shorten( $credit, $width / 2, 1, array( 20, 20 ), CardLook::WHITE, false );
		$left = $x + $width - $text->ink_width - 36 * $unit;
		$canvas->fill( $left, $bottom - $text->height - 20 * $unit, $text->ink_width + 20 * $unit, $text->height + 4 * $unit, 0x000000, 0.6 );
		$canvas->write( $text, $left + 10 * $unit, $bottom - $text->height - 18 * $unit );
	}

	/**
	 * The watermark of the newspaper on a photo, if it is switched on.
	 *
	 * @param CardCanvas $canvas The card.
	 * @param float      $x      Start edge of the photo.
	 * @param float      $y      Top edge.
	 * @param float      $width  Width of the photo.
	 * @param float      $height Height of the photo.
	 */
	private function draw_watermark( CardCanvas $canvas, float $x, float $y, float $width, float $height ): void {
		$mark = $this->brand->get_watermark();
		if ( 'off' === $mark['kind'] ) {
			return;
		}
		$ids   = $this->brand->get_picture_ids();
		$logo  = $ids['logo_dark'] ? $ids['logo_dark'] : $ids['logo'];
		$size  = array(
			'small'  => 0.16,
			'medium' => 0.24,
			'large'  => 0.34,
		)[ $mark['size'] ] ?? 0.24;
		$gap   = 30 * $canvas->unit;
		$text  = $canvas->shorten( $this->brand->get_name(), $width * $size * 1.5, 1, array( 24, 44 ), CardLook::WHITE );
		$photo = 'logo' === $mark['kind'] && $logo ? new CardPhoto( $logo ) : null;
		$wide  = $photo ? $width * $size : $text->ink_width;
		$high  = $photo ? $wide / $photo->get_ratio() : $text->height;
		$left  = str_ends_with( $mark['corner'], 'left' ) !== $canvas->is_rtl ? $x + $gap : $x + $width - $gap - $wide;
		$top   = str_starts_with( $mark['corner'], 'top' ) ? $y + $gap : $y + $height - $gap - $high;
		$canvas->blend(
			$mark['strength'],
			static function () use ( $canvas, $photo, $text, $left, $top, $wide, $high ): void {
				if ( ! $photo || ! $canvas->place_photo( $photo, $left, $top, $wide, $high ) ) {
					$canvas->write( $text, $left, $top );
				}
			}
		);
	}

	/**
	 * A line around the card.
	 *
	 * @param CardCanvas $canvas The card.
	 * @param int        $color  Its color.
	 */
	private function draw_frame( CardCanvas $canvas, int $color ): void {
		$line = max( 2, 12 * $canvas->unit );
		$canvas->fill( 0, 0, $canvas->width, $line, $color );
		$canvas->fill( 0, $canvas->height - $line, $canvas->width, $line, $color );
		$canvas->fill( 0, 0, $line, $canvas->height, $color );
		$canvas->fill( $canvas->width - $line, 0, $line, $canvas->height, $color );
	}

	/**
	 * The finished file.
	 *
	 * @param CardCanvas $canvas    The card.
	 * @param bool       $has_photo Photos become JPEG, words stay sharp as PNG.
	 * @return array{bytes: string, type: string}
	 */
	private function write_file( CardCanvas $canvas, bool $has_photo ): array {
		ob_start();
		if ( $has_photo ) {
			imageinterlace( $canvas->image, true );
			imagejpeg( $canvas->image, null, 86 );
		} else {
			imagepng( $canvas->image, null, 7 );
		}
		return array(
			'bytes' => (string) ob_get_clean(),
			'type'  => $has_photo ? 'jpg' : 'png',
		);
	}
}
