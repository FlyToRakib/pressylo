<?php
/**
 * Light files for the website.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\MediaLibrary;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WordPress cuts the sizes of a JPEG photo as WebP, once, when it is uploaded.
 * The photo itself stays JPEG, and so do the sizes for emails, networks and
 * search engines, because not all of them can read WebP. A server that cannot
 * write WebP goes on with JPEG.
 */
final class WebsitePictures {

	/**
	 * A whole photo for emails and posts in networks.
	 */
	public const POST = 'pressylo-post';

	private const POST_LENGTH = 1080;

	/**
	 * Sizes that leave the website. They stay JPEG.
	 */
	private const SHARED = array( self::POST, 'pressylo-wide', 'pressylo-standard', 'pressylo-square' );

	/**
	 * Small pictures in emails, and at the same time for the website.
	 */
	private const SMALL = 'medium';

	/**
	 * Clearly smaller than JPEG, and nobody sees a difference.
	 */
	private const QUALITY = 82;

	/**
	 * Endings of files whose sizes could get the same names.
	 */
	private const ENDINGS = array( 'jpg', 'jpeg', 'jpe', 'webp' );

	/**
	 * Width, height and crop of the size that is cut now.
	 *
	 * @var array{int, int, bool}|null
	 */
	private static ?array $wanted = null;

	/**
	 * Connects it with WordPress.
	 */
	public static function register(): void {
		// At once: after an update, modules start when "after_setup_theme" is over.
		add_image_size( self::POST, self::POST_LENGTH, self::POST_LENGTH );
		// WordPress does not tell the format filter which size it saves, but it asks for the measures directly before.
		add_filter( 'image_resize_dimensions', self::remember_size( ... ), 10, 6 );
		add_filter( 'image_editor_output_format', self::choose_format( ... ), 10, 2 );
		add_filter( 'wp_editor_set_quality', static fn( mixed $quality, string $type ): mixed => 'image/webp' === $type ? self::QUALITY : $quality, 10, 2 );
		add_filter( 'wp_unique_filename', self::choose_name( ... ), 10, 3 );
		add_filter( 'wp_calculate_image_srcset_meta', self::leave_out_shared( ... ), 10, 3 );
	}

	/**
	 * The size of a photo for emails and posts in networks.
	 *
	 * @param int $id The photo.
	 */
	public static function find_post_size( int $id ): string {
		$metadata = wp_get_attachment_metadata( $id );
		$sizes    = is_array( $metadata ) ? $metadata['sizes'] ?? array() : array();
		if ( isset( $sizes[ self::POST ] ) ) {
			return self::POST;
		}
		// An older photo has only the large size. A small new one has no JPEG but itself.
		return ( $sizes['large']['mime-type'] ?? '' ) === get_post_mime_type( $id ) ? 'large' : 'full';
	}

	/**
	 * Notes which size comes next.
	 *
	 * @param mixed $result      Of other filters. It stays.
	 * @param int   $from_width  Width of the photo.
	 * @param int   $from_height Its height.
	 * @param mixed $width       Wanted width.
	 * @param mixed $height      Wanted height.
	 * @param mixed $crop        Whether it is cropped, or where.
	 */
	private static function remember_size( mixed $result, int $from_width, int $from_height, mixed $width, mixed $height, mixed $crop ): mixed {
		self::$wanted = array( (int) $width, (int) $height, (bool) $crop );
		return $result;
	}

	/**
	 * Says in which format a size is saved.
	 *
	 * @param mixed $formats New type for each type.
	 * @param mixed $file    Name of the new file. Empty for a size of a photo.
	 */
	private static function choose_format( mixed $formats, mixed $file ): mixed {
		$wanted = self::$wanted;
		if ( ! is_array( $formats ) || $file || ! $wanted ) {
			return $formats;
		}
		self::$wanted = null;
		$sizes        = wp_get_registered_image_subsizes();
		foreach ( array( self::SMALL, ...self::SHARED ) as $name ) {
			$size = $sizes[ $name ] ?? null;
			if ( $size && array( (int) $size['width'], (int) $size['height'], (bool) $size['crop'] ) === $wanted ) {
				return $formats;
			}
		}
		return array( 'image/jpeg' => 'image/webp' ) + $formats;
	}

	/**
	 * Keeps the sizes of "boat.jpg" and "boat.webp" apart.
	 *
	 * @param string $name   Name that is free.
	 * @param string $ending With the dot.
	 * @param string $folder Where the file comes.
	 */
	private static function choose_name( string $name, string $ending, string $folder ): string {
		$type = strtolower( ltrim( $ending, '.' ) );
		if ( ! in_array( $type, self::ENDINGS, true ) ) {
			return $name;
		}
		$start  = pathinfo( $name, PATHINFO_FILENAME );
		$free   = $start;
		$number = 0;
		while ( array_filter( self::ENDINGS, static fn( string $other ): bool => file_exists( "{$folder}/{$free}.{$other}" ) ) ) {
			++$number;
			$free = "{$start}-{$number}";
		}
		return $free === $start ? $name : "{$free}.{$type}";
	}

	/**
	 * Browsers choose only between light files.
	 *
	 * @param mixed  $metadata About the photo.
	 * @param mixed  $size     Width and height on the page.
	 * @param string $url      The file that the page names.
	 */
	private static function leave_out_shared( mixed $metadata, mixed $size, string $url ): mixed {
		if ( ! is_array( $metadata ) || ! is_array( $metadata['sizes'] ?? null ) || ! in_array( 'image/webp', array_column( $metadata['sizes'], 'mime-type' ), true ) ) {
			return $metadata;
		}
		foreach ( self::SHARED as $name ) {
			$shared = $metadata['sizes'][ $name ] ?? null;
			if ( $shared && 'image/jpeg' === $shared['mime-type'] && ! str_ends_with( $url, "/{$shared['file']}" ) ) {
				unset( $metadata['sizes'][ $name ] );
			}
		}
		return $metadata;
	}
}
