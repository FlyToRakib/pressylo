<?php
/**
 * Gives light files to one older image.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\ImageOptimization;

use Pressylo\Modules\MediaLibrary\PictureMemory;
use Pressylo\Modules\MediaLibrary\WebsitePictures;
use WP_Image_Editor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * All or nothing: first every new file is made, then WordPress hears of them.
 * Readers see the old files until that moment. Nothing that was there is
 * changed or deleted, because published articles name these files.
 */
final class ExistingImage {

	/**
	 * What is needed.
	 *
	 * @param ImageConverter $converter Makes light files.
	 */
	public function __construct( private readonly ImageConverter $converter ) {
	}

	/**
	 * Optimizes it.
	 *
	 * @param int $id The image.
	 */
	public function optimize( int $id ): ImageResult {
		if ( $this->is_ready( $id ) ) {
			return ImageResult::Ready;
		}
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$metadata = self::read_metadata( $id );
		$heavy    = self::find_heavy( $metadata, $id );
		$folder   = dirname( (string) get_attached_file( $id ) );
		$editor   = self::open( $id, $metadata );
		if ( ! $editor ) {
			return ImageResult::Skipped;
		}
		// What is missing is made, too: an older image has not all sizes of today.
		$wanted = array_intersect_key( wp_get_registered_image_subsizes(), $heavy + wp_get_missing_image_subsizes( $id ) );
		$made   = $this->converter->run( static fn(): array => $editor->multi_resize( $wanted ) );
		unset( $editor );
		$light = array_filter( array_intersect_key( $made, $heavy ), static fn( array $size ): bool => ImageConverter::LIGHT === $size['mime-type'] );
		// Somebody may have changed or deleted the image in the meantime.
		clean_attachment_cache( $id );
		if ( count( $light ) < count( $heavy ) || self::read_metadata( $id ) !== $metadata ) {
			self::remove( $folder, $made, array( $metadata['sizes'], self::read_metadata( $id )['sizes'], WebsitePictures::get_kept_files( $id ) ) );
			return ImageResult::Skipped;
		}
		WebsitePictures::keep_files( $id, $heavy );
		$metadata['sizes'] = $made + $metadata['sizes'];
		/** This filter is documented in wp-admin/includes/image.php */
		$metadata = apply_filters( 'wp_generate_attachment_metadata', $metadata, $id, 'update' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- A filter of WordPress.
		wp_update_attachment_metadata( $id, $metadata );
		return ImageResult::Optimized;
	}

	/**
	 * Whether there is nothing to do. It costs almost nothing.
	 *
	 * @param int $id The image.
	 */
	public function is_ready( int $id ): bool {
		return $this->converter->is_brand( $id ) || ! self::find_heavy( self::read_metadata( $id ), $id );
	}

	/**
	 * Files for the website that are not light yet.
	 *
	 * @param array<string, mixed> $metadata About the image.
	 * @param int                  $id       The image.
	 * @return array<string, array<string, mixed>>
	 */
	private static function find_heavy( array $metadata, int $id ): array {
		$type = get_post_mime_type( $id );
		if ( ! in_array( $type, ImageConverter::HEAVY, true ) ) {
			return array();
		}
		return array_filter(
			array_intersect_key( $metadata['sizes'], wp_get_registered_image_subsizes() ),
			static fn( mixed $size, string $name ): bool => is_array( $size ) && ImageConverter::is_for_website( $name ) && wp_check_filetype( (string) ( $size['file'] ?? '' ) )['type'] === $type,
			ARRAY_FILTER_USE_BOTH
		);
	}

	/**
	 * What WordPress knows about the image.
	 *
	 * @param int $id The image.
	 * @return array<string, mixed> With "sizes".
	 */
	private static function read_metadata( int $id ): array {
		$metadata = wp_get_attachment_metadata( $id, true );
		$metadata = is_array( $metadata ) ? $metadata : array();
		return array( 'sizes' => is_array( $metadata['sizes'] ?? null ) ? $metadata['sizes'] : array() ) + $metadata;
	}

	/**
	 * Opens the best file that fits into the memory.
	 *
	 * @param int                  $id       The image.
	 * @param array<string, mixed> $metadata About it.
	 * @return WP_Image_Editor|null Null when none can be used.
	 */
	private static function open( int $id, array $metadata ): ?WP_Image_Editor {
		wp_raise_memory_limit( 'image' );
		$shown = (string) get_attached_file( $id );
		// The uploaded file is better than the one WordPress made of it, but not when a person has changed that one.
		$is_edited = 1 === preg_match( '/-e\d{13}\./', wp_basename( $shown ) );
		foreach ( $is_edited ? array( $shown ) : array_unique( array( (string) wp_get_original_image_path( $id ), $shown ) ) as $path ) {
			$size = is_file( $path ) ? wp_getimagesize( $path ) : false;
			if ( ! $size || ! PictureMemory::has_room( $size[0], $size[1] ) ) {
				continue;
			}
			// The light files of "boat.jpg" and "boat.png" would have the same names.
			if ( ImageConverter::is_name_used( dirname( $path ) . '/' . pathinfo( $path, PATHINFO_FILENAME ), $path ) ) {
				return null;
			}
			$editor = wp_get_image_editor( $path );
			if ( is_wp_error( $editor ) ) {
				continue;
			}
			$editor->maybe_exif_rotate();
			$size = $editor->get_size();
			// Files of another shape would be no sizes of this image.
			if ( $size && wp_image_matches_ratio( (int) $size['width'], (int) $size['height'], (int) ( $metadata['width'] ?? 0 ), (int) ( $metadata['height'] ?? 0 ) ) ) {
				return $editor;
			}
		}
		return null;
	}

	/**
	 * Removes new files that nobody will use.
	 *
	 * @param string                                    $folder Where they are.
	 * @param array<string, array<string, mixed>>       $made   New files by size.
	 * @param list<array<string, array<string, mixed>>> $known  Files that are in use.
	 */
	private static function remove( string $folder, array $made, array $known ): void {
		$used = array_merge( ...array_map( static fn( array $sizes ): array => array_column( $sizes, 'file' ), $known ) );
		foreach ( array_diff( array_column( $made, 'file' ), $used ) as $file ) {
			wp_delete_file_from_directory( "{$folder}/{$file}", $folder );
		}
	}
}
