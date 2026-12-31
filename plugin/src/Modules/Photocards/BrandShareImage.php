<?php
/**
 * Picture for shared links to pages without a photo.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Photocards;

use Pressylo\Platform\Brand\Brand;
use Pressylo\Platform\Data\PublicFiles;
use Pressylo\Text\Drawing\TextPainter;
use Pressylo\Text\Font\FontSet;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Made from name, logo and color, until the newspaper has its own.
 */
final class BrandShareImage {

	private const OPTION = 'pressylo_brand_share_image';
	private const WIDTH  = 1200;
	private const HEIGHT = 630;

	/**
	 * What is needed.
	 *
	 * @param Brand       $brand The brand.
	 * @param PublicFiles $files Keeps the picture.
	 */
	public function __construct( private readonly Brand $brand, private readonly PublicFiles $files ) {
	}

	/**
	 * The picture for the tags of a page.
	 *
	 * @return array{url: string, width: int, height: int, alt: string}|null
	 */
	public function find(): ?array {
		$kept = get_option( self::OPTION );
		return is_array( $kept ) && '' !== ( $kept['file'] ?? '' ) ? array(
			'url'    => $this->files->get_picture_url( (string) $kept['file'] ),
			'width'  => self::WIDTH,
			'height' => self::HEIGHT,
			'alt'    => $this->brand->get_name(),
		) : null;
	}

	/**
	 * Draws it again when the brand has changed.
	 */
	public function renew(): void {
		$pictures = $this->brand->get_picture_ids();
		$source   = md5( (string) wp_json_encode( array( $this->brand->get_name(), $this->brand->get_accent_color(), $pictures['logo'], $pictures['share_image'] ) ) );
		$kept     = get_option( self::OPTION );
		$old      = is_array( $kept ) ? (string) ( $kept['file'] ?? '' ) : '';
		if ( is_array( $kept ) && ( $kept['source'] ?? '' ) === $source ) {
			return;
		}
		$bytes = $pictures['share_image'] ? '' : $this->draw( $pictures['logo'] );
		update_option(
			self::OPTION,
			array(
				'source' => $source,
				'file'   => '' === $bytes ? '' : $this->files->write_picture( 'brand-' . substr( $source, 0, 12 ), 'png', $bytes ),
			),
			true
		);
		if ( '' !== $old ) {
			$this->files->remove_picture( $old );
		}
	}

	/**
	 * Draws it.
	 *
	 * @param int $logo_id The logo, or 0.
	 * @return string Empty when this server cannot draw, or lacks the letters.
	 */
	private function draw( int $logo_id ): string {
		$fonts = CardPainter::can_draw() ? FontSet::standard() : null;
		$name  = $this->brand->get_name();
		if ( ! $fonts || $fonts->find_missing( $name ) ) {
			return '';
		}
		$color  = CardLook::read( $this->brand->get_accent_color() );
		$canvas = new CardCanvas( self::WIDTH, self::HEIGHT, is_rtl(), $fonts, new TextPainter() );
		$canvas->fill( 0, 0, self::WIDTH, self::HEIGHT, CardLook::WHITE );
		$canvas->fill( 0, self::HEIGHT - 24, self::WIDTH, 24, $color );
		$size = $logo_id ? wp_get_attachment_image_src( $logo_id, 'full' ) : false;
		if ( $size && min( $size[1], $size[2] ) > 0 ) {
			$scale  = min( 760 / $size[1], 300 / $size[2] );
			$width  = $size[1] * $scale;
			$height = $size[2] * $scale;
			if ( $canvas->place_photo( new CardPhoto( $logo_id ), ( self::WIDTH - $width ) / 2, ( self::HEIGHT - 24 - $height ) / 2, $width, $height ) ) {
				return self::write( $canvas );
			}
		}
		$text = $canvas->shorten( $name, self::WIDTH - 200, 2, array( 60, 120 ), CardLook::INK );
		$canvas->write( $text, ( self::WIDTH - $text->ink_width ) / 2, ( self::HEIGHT - 24 - $text->height ) / 2 );
		return self::write( $canvas );
	}

	/**
	 * The finished file.
	 *
	 * @param CardCanvas $canvas The picture.
	 */
	private static function write( CardCanvas $canvas ): string {
		ob_start();
		imagepng( $canvas->image, null, 7 );
		return (string) ob_get_clean();
	}
}
