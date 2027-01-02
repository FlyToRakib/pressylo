<?php
/**
 * Whether the server can open a picture.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\MediaLibrary;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * PHP stops in the middle when its memory is used up. Nothing can catch that.
 */
final class PictureMemory {

	/**
	 * Bytes that one pixel needs while two pictures are open.
	 */
	private const PIXEL_BYTES = 10;

	/**
	 * Whether a picture fits into the memory that is left.
	 *
	 * @param int $width  Its width.
	 * @param int $height Its height.
	 */
	public static function has_room( int $width, int $height ): bool {
		$limit = wp_convert_hr_to_bytes( (string) ini_get( 'memory_limit' ) );
		return $limit <= 0 || $width * $height * self::PIXEL_BYTES <= $limit - memory_get_usage( true );
	}
}
