<?php
/**
 * A photo for a card.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Photocards;

use GdImage;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Known by its file, opened only when it is drawn.
 */
final readonly class CardPhoto {

	/**
	 * Bytes that one pixel needs while two pictures are open.
	 */
	private const PIXEL_BYTES = 10;

	/**
	 * A photo.
	 *
	 * @param int    $id                 Its id.
	 * @param int    $focal_x            Where the important part is, in percent.
	 * @param int    $focal_y            The same from the top.
	 * @param string $credit             Who took it.
	 * @param bool   $is_credit_required Whether the licence asks for the name.
	 */
	public function __construct( public int $id, public int $focal_x = 50, public int $focal_y = 50, public string $credit = '', public bool $is_credit_required = false ) {
	}

	/**
	 * Width divided by height.
	 */
	public function get_ratio(): float {
		$metadata = wp_get_attachment_metadata( $this->id );
		return is_array( $metadata ) && ! empty( $metadata['width'] ) && ! empty( $metadata['height'] ) ? $metadata['width'] / $metadata['height'] : 1.0;
	}

	/**
	 * Opens the smallest file that is large enough.
	 *
	 * @param int $width  Wanted width.
	 * @param int $height Wanted height.
	 */
	public function open( int $width, int $height ): ?GdImage {
		$path = $this->find_file( $width, $height );
		$size = '' === $path ? false : wp_getimagesize( $path );
		if ( ! $size || $size[0] * $size[1] * self::PIXEL_BYTES > self::get_free_memory() ) {
			return null;
		}
		$image = @imagecreatefromstring( (string) file_get_contents( $path ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A broken file on this server only means a card without photo.
		return $image ? $image : null;
	}

	/**
	 * The file.
	 *
	 * @param int $width  Wanted width.
	 * @param int $height Wanted height.
	 */
	private function find_file( int $width, int $height ): string {
		$full     = (string) get_attached_file( $this->id );
		$metadata = wp_get_attachment_metadata( $this->id );
		$sizes    = is_array( $metadata ) && is_array( $metadata['sizes'] ?? null ) ? $metadata['sizes'] : array();
		$sizes    = array_diff_key( $sizes, array_flip( MarkedPhotos::read( $this->id )['sizes'] ) );
		$ratio    = $this->get_ratio();
		$best     = '';
		$smallest = PHP_INT_MAX;
		foreach ( $sizes as $size ) {
			$is_whole = $size['height'] > 0 && abs( $size['width'] / $size['height'] - $ratio ) < 0.02;
			$path     = dirname( $full ) . '/' . $size['file'];
			if ( $is_whole && $size['width'] >= $width && $size['height'] >= $height && $size['width'] < $smallest && is_file( $path ) ) {
				$smallest = $size['width'];
				$best     = $path;
			}
		}
		return '' === $best && is_file( $full ) ? $full : $best;
	}

	/**
	 * Memory that is left.
	 */
	private static function get_free_memory(): int {
		$limit = wp_convert_hr_to_bytes( (string) ini_get( 'memory_limit' ) );
		return $limit > 0 ? $limit - memory_get_usage( true ) : PHP_INT_MAX;
	}
}
