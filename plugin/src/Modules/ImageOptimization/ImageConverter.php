<?php
/**
 * Makes light files.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\ImageOptimization;

use Closure;
use Pressylo\Modules\MediaLibrary\WebsitePictures;
use Pressylo\Platform\Brand\Brand;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WordPress cuts the sizes of a JPEG or PNG image as WebP, in the same step in
 * which it makes them smaller. The image itself keeps its format, and so do
 * the sizes that leave the website. Logos and icons keep it in all sizes. A
 * server that cannot write WebP goes on with the format of the image.
 */
final class ImageConverter {

	public const LIGHT = 'image/webp';

	/**
	 * Images that get light files.
	 */
	public const HEAVY = array( 'image/jpeg', 'image/png' );

	/**
	 * Endings of files whose light files would get the same names.
	 */
	private const ENDINGS = array( 'jpg', 'jpeg', 'jpe', 'png', 'webp' );

	/**
	 * Width, height and crop of the size that is cut now.
	 *
	 * @var array{int, int, bool}|null
	 */
	private ?array $wanted = null;

	/**
	 * Whether the sizes of a logo or an icon are cut now.
	 *
	 * @var bool
	 */
	private bool $is_brand = false;

	/**
	 * Whether an older image is optimized now, whatever is set for new ones.
	 *
	 * @var bool
	 */
	private bool $is_asked = false;

	/**
	 * What is needed.
	 *
	 * @param Brand         $brand    Knows logos and icons.
	 * @param ImageSettings $settings Decisions of the owner.
	 */
	public function __construct(
		private readonly Brand $brand,
		private readonly ImageSettings $settings,
	) {
	}

	/**
	 * Whether the server can write light files.
	 */
	public static function can_write(): bool {
		return wp_image_editor_supports( array( 'mime_type' => self::LIGHT ) );
	}

	/**
	 * Whether a size becomes a light file.
	 *
	 * @param string $name Name of the size.
	 */
	public static function is_for_website( string $name ): bool {
		return ! in_array( $name, WebsitePictures::SHARED, true );
	}

	/**
	 * Whether an image is a logo or an icon.
	 *
	 * @param int $id The image.
	 */
	public function is_brand( int $id ): bool {
		return in_array( $id, $this->brand->get_picture_ids(), true );
	}

	/**
	 * Cuts sizes of an older image.
	 *
	 * @template Result
	 * @param Closure(): Result $cut Does it.
	 * @return Result
	 */
	public function run( Closure $cut ): mixed {
		$this->is_asked = true;
		try {
			return $cut();
		} finally {
			$this->is_asked = false;
			$this->wanted   = null;
		}
	}

	/**
	 * Notes whose sizes come next.
	 *
	 * @param int $id The image.
	 */
	public function note_image( int $id ): void {
		$this->is_brand = $this->is_brand( $id );
	}

	/**
	 * Notes which size comes next. WordPress does not tell it when it asks for
	 * the format, but it asks for the measures directly before.
	 *
	 * @param int  $width   Wanted width.
	 * @param int  $height  Wanted height.
	 * @param bool $is_crop Whether it is cropped.
	 */
	public function note_size( int $width, int $height, bool $is_crop ): void {
		$this->wanted = array( $width, $height, $is_crop );
	}

	/**
	 * Says in which format a size is saved.
	 *
	 * @param mixed $formats New type for each type.
	 * @param mixed $file    Name of the new file. Empty for a size of an image.
	 */
	public function choose_format( mixed $formats, mixed $file ): mixed {
		$wanted = $this->wanted;
		if ( ! is_array( $formats ) || $file || ! $wanted ) {
			return $formats;
		}
		$this->wanted = null;
		if ( $this->is_brand || ! $this->is_active() ) {
			return $formats;
		}
		$sizes = wp_get_registered_image_subsizes();
		foreach ( WebsitePictures::SHARED as $name ) {
			$size = $sizes[ $name ] ?? null;
			if ( $size && array( (int) $size['width'], (int) $size['height'], (bool) $size['crop'] ) === $wanted ) {
				return $formats;
			}
		}
		return array_fill_keys( self::HEAVY, self::LIGHT ) + $formats;
	}

	/**
	 * Says how good a file is saved.
	 *
	 * @param mixed  $quality From WordPress.
	 * @param string $type    Type of the file.
	 */
	public function choose_quality( mixed $quality, string $type ): mixed {
		return self::LIGHT === $type && $this->is_active() ? $this->settings->get_quality()->get_number() : $quality;
	}

	/**
	 * Keeps the sizes of "boat.jpg" and "boat.webp" apart.
	 *
	 * @param string $name   Name that is free.
	 * @param string $ending With the dot.
	 * @param string $folder Where the file comes.
	 */
	public function choose_name( string $name, string $ending, string $folder ): string {
		$type = strtolower( ltrim( $ending, '.' ) );
		if ( ! in_array( $type, self::ENDINGS, true ) || ! $this->is_active() ) {
			return $name;
		}
		$start  = pathinfo( $name, PATHINFO_FILENAME );
		$free   = $start;
		$number = 0;
		while ( self::is_name_used( "{$folder}/{$free}" ) ) {
			++$number;
			$free = "{$start}-{$number}";
		}
		return $free === $start ? $name : "{$free}.{$type}";
	}

	/**
	 * Whether an image has this name, with any ending.
	 *
	 * @param string $path   Path without the ending.
	 * @param string $except File that does not count.
	 */
	public static function is_name_used( string $path, string $except = '' ): bool {
		// Some servers find "boat.jpg" as "boat.JPG", too. The real path is the same then.
		$own = '' === $except ? false : realpath( $except );
		foreach ( array( ...self::ENDINGS, ...array_map( strtoupper( ... ), self::ENDINGS ) ) as $ending ) {
			$found = realpath( "{$path}.{$ending}" );
			if ( $found && $found !== $own ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Whether sizes become light now.
	 */
	private function is_active(): bool {
		return $this->is_asked || $this->settings->is_on_upload();
	}
}
