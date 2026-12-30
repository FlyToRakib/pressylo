<?php
/**
 * The watermark of the newspaper.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Photocards;

use Pressylo\Platform\Brand\Brand;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The same look on photocards and on own photos.
 */
final readonly class Watermark {

	private const WIDTHS = array(
		'small'  => 0.16,
		'medium' => 0.24,
		'large'  => 0.34,
	);

	/**
	 * What is needed.
	 *
	 * @param Brand $brand Name and signs of the newspaper.
	 */
	public function __construct( private Brand $brand ) {
	}

	/**
	 * Whether own photos in articles get it, too.
	 */
	public function is_on_photos(): bool {
		$mark = $this->brand->get_watermark();
		return 'off' !== $mark['kind'] && $mark['is_on_own_photos'];
	}

	/**
	 * Another value as soon as it looks different.
	 */
	public function get_version(): string {
		return md5( (string) wp_json_encode( array( $this->brand->get_watermark(), $this->find_logo(), $this->brand->get_name() ) ) );
	}

	/**
	 * Draws it into a corner of a photo, if it is switched on.
	 *
	 * @param CardCanvas $canvas The picture.
	 * @param float      $x      Start edge of the photo.
	 * @param float      $y      Top edge.
	 * @param float      $width  Width of the photo.
	 * @param float      $height Height of the photo.
	 */
	public function draw( CardCanvas $canvas, float $x, float $y, float $width, float $height ): void {
		$mark = $this->brand->get_watermark();
		if ( 'off' === $mark['kind'] ) {
			return;
		}
		$logo  = $this->find_logo();
		$gap   = 30 * $canvas->unit;
		$size  = self::WIDTHS[ $mark['size'] ] ?? self::WIDTHS['medium'];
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
	 * The logo for dark ground, or the usual one.
	 */
	private function find_logo(): int {
		$ids = $this->brand->get_picture_ids();
		return $ids['logo_dark'] ? $ids['logo_dark'] : $ids['logo'];
	}
}
