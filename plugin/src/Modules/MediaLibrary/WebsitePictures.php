<?php
/**
 * Light files for the website.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\MediaLibrary;

use Pressylo\Platform\Brand\Brand;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WordPress cuts the sizes of a JPEG or PNG picture as WebP, once, when it is
 * uploaded. The picture itself keeps its format, and so do the sizes for
 * emails, networks and search engines, because not all of them can read WebP.
 * Logos and icons keep it in all sizes. A server that cannot write WebP goes on
 * with the format of the picture.
 */
final class WebsitePictures {

	/**
	 * A whole photo for emails and posts in networks.
	 */
	public const POST = 'pressylo-post';

	private const POST_LENGTH = 1080;

	/**
	 * Sizes that leave the website. They keep the format of the picture.
	 */
	private const SHARED = array( self::POST, 'pressylo-wide', 'pressylo-standard', 'pressylo-square' );

	/**
	 * Small pictures in emails, and at the same time for the website.
	 */
	private const SMALL = 'medium';

	/**
	 * Clearly smaller than JPEG and PNG. Photos and small letters stay sharp.
	 */
	private const QUALITY = 82;

	/**
	 * Endings of files whose sizes could get the same names.
	 */
	private const ENDINGS = array( 'jpg', 'jpeg', 'jpe', 'png', 'webp' );

	/**
	 * A light file of this width is enough, so no browser needs a heavy PNG.
	 */
	private const ENOUGH_WIDTH = 1024;

	/**
	 * Width, height and crop of the size that is cut now.
	 *
	 * @var array{int, int, bool}|null
	 */
	private static ?array $wanted = null;

	/**
	 * Whether the sizes of a logo or an icon are cut now.
	 *
	 * @var bool
	 */
	private static bool $is_brand = false;

	/**
	 * Connects it with WordPress.
	 *
	 * @param Brand $brand Knows logos and icons.
	 */
	public static function register( Brand $brand ): void {
		// At once: after an update, modules start when "after_setup_theme" is over.
		add_image_size( self::POST, self::POST_LENGTH, self::POST_LENGTH );
		// WordPress does not tell the format filter which size it saves, but it asks for the measures directly before.
		add_filter( 'image_resize_dimensions', self::remember_size( ... ), 10, 6 );
		add_filter( 'image_editor_output_format', self::choose_format( ... ), 10, 2 );
		add_filter( 'wp_editor_set_quality', static fn( mixed $quality, string $type ): mixed => 'image/webp' === $type ? self::QUALITY : $quality, 10, 2 );
		add_filter( 'wp_unique_filename', self::choose_name( ... ), 10, 3 );
		add_filter( 'wp_calculate_image_srcset_meta', self::leave_out_shared( ... ), 10, 3 );
		add_filter( 'wp_calculate_image_srcset', self::leave_out_heavy( ... ), 10, 4 );
		foreach ( array( 'intermediate_image_sizes_advanced', 'wp_get_missing_image_subsizes' ) as $hook ) {
			add_filter( $hook, static fn( mixed $sizes, mixed $metadata, int $id ): mixed => self::look_for_brand( $sizes, $id, $brand ), 10, 3 );
		}
		foreach ( array( 'added_option', 'updated_option' ) as $hook ) {
			add_action(
				$hook,
				static function ( string $option ) use ( $brand ): void {
					if ( in_array( $option, array( 'pressylo_brand', 'site_icon', 'theme_mods_' . get_stylesheet() ), true ) ) {
						self::restore_brand( $brand );
					}
				}
			);
		}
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
	 * Cuts logos and icons again in their own format. A picture becomes one only
	 * after it was uploaded.
	 *
	 * @param Brand $brand Knows them.
	 */
	public static function restore_brand( Brand $brand ): void {
		foreach ( array_unique( array_filter( $brand->get_picture_ids() ) ) as $id ) {
			$metadata = wp_get_attachment_metadata( $id, true );
			$sizes    = is_array( $metadata ) ? $metadata['sizes'] ?? array() : array();
			$light    = array_filter( $sizes, static fn( array $size ): bool => 'image/webp' === ( $size['mime-type'] ?? '' ) );
			if ( ! is_array( $metadata ) || ! $light || 'image/webp' === get_post_mime_type( $id ) ) {
				continue;
			}
			// An article may show a light file, so they stay. WordPress deletes files of this list together with the picture.
			$kept = get_post_meta( $id, '_wp_attachment_backup_sizes', true );
			$kept = is_array( $kept ) ? $kept : array();
			foreach ( $light as $name => $size ) {
				$kept[ "{$name}-webp" ] = $size;
			}
			update_post_meta( $id, '_wp_attachment_backup_sizes', wp_slash( $kept ) );
			$metadata['sizes'] = array_diff_key( $sizes, $light );
			wp_update_attachment_metadata( $id, $metadata );
			require_once ABSPATH . 'wp-admin/includes/image.php';
			wp_update_image_subsizes( $id );
		}
	}

	/**
	 * Notes whose sizes come next.
	 *
	 * @param mixed $sizes They stay.
	 * @param int   $id    The picture.
	 * @param Brand $brand Knows logos and icons.
	 */
	private static function look_for_brand( mixed $sizes, int $id, Brand $brand ): mixed {
		self::$is_brand = in_array( $id, $brand->get_picture_ids(), true );
		return $sizes;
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
		if ( ! is_array( $formats ) || $file || ! $wanted || self::$is_brand ) {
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
		return array(
			'image/jpeg' => 'image/webp',
			'image/png'  => 'image/webp',
		) + $formats;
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
			if ( $shared && 'image/webp' !== $shared['mime-type'] && ! str_ends_with( $url, "/{$shared['file']}" ) ) {
				unset( $metadata['sizes'][ $name ] );
			}
		}
		return $metadata;
	}

	/**
	 * Takes a large PNG itself out of the choice.
	 *
	 * @param mixed  $sources  Files by width.
	 * @param mixed  $size     Width and height on the page.
	 * @param string $url      The file that the page names.
	 * @param mixed  $metadata About the picture.
	 */
	private static function leave_out_heavy( mixed $sources, mixed $size, string $url, mixed $metadata ): mixed {
		$name = is_array( $metadata ) ? wp_basename( (string) ( $metadata['file'] ?? '' ) ) : '';
		if ( ! is_array( $sources ) || ! str_ends_with( strtolower( $name ), '.png' ) ) {
			return $sources;
		}
		$light = array_filter( $sources, static fn( array $source ): bool => $source['value'] >= self::ENOUGH_WIDTH && str_ends_with( $source['url'], '.webp' ) );
		$rest  = array_filter( $sources, static fn( array $source ): bool => wp_basename( $source['url'] ) !== $name );
		// WordPress names no files when there is only one.
		return $light && count( $rest ) > 1 ? $rest : $sources;
	}
}
