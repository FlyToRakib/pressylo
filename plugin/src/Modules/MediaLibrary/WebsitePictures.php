<?php
/**
 * Which file of a picture goes where.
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
 * A picture can have light files (WebP) for the website, next to files in its
 * own format. The module "Image optimization" makes them. This works without
 * it, so pictures stay right when the module is switched off.
 */
final class WebsitePictures {

	/**
	 * A whole photo for emails and posts in networks.
	 */
	public const POST = 'pressylo-post';

	private const POST_LENGTH = 1080;

	/**
	 * Small pictures in emails, and at the same time for the website.
	 */
	private const SMALL = 'medium';

	/**
	 * Sizes for emails, networks and search engines. Not all of them can read
	 * WebP, so these keep the format of the picture.
	 */
	public const SHARED = array( self::SMALL, self::POST, 'pressylo-wide', 'pressylo-standard', 'pressylo-square' );

	/**
	 * Files that WordPress deletes together with the picture.
	 */
	private const KEPT = '_wp_attachment_backup_sizes';

	/**
	 * Name for an old file among the sizes, only while files are chosen.
	 */
	private const OLD = 'pressylo-old';

	/**
	 * A light file of this width is enough, so no browser needs a heavy PNG.
	 */
	private const ENOUGH_WIDTH = 1024;

	/**
	 * Connects it with WordPress.
	 *
	 * @param Brand $brand Knows logos and icons.
	 */
	public static function register( Brand $brand ): void {
		// At once: after an update, modules start when "after_setup_theme" is over.
		add_image_size( self::POST, self::POST_LENGTH, self::POST_LENGTH );
		add_filter( 'wp_calculate_image_srcset_meta', self::choose_files( ... ), 10, 4 );
		add_filter( 'wp_calculate_image_srcset', self::choose_sources( ... ), 10, 4 );
		add_filter( 'wp_image_src_get_dimensions', static fn( mixed $size, string $url, mixed $metadata, int $id ): mixed => $size ? $size : self::find_old_size( $id, $url ), 10, 4 );
		add_filter( 'wp_image_file_matches_image_meta', static fn( bool $is_known, string $url, mixed $metadata, int $id ): bool => $is_known || null !== self::find_old_file( $id, $url ), 10, 4 );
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
			self::keep_files( $id, $light );
			$metadata['sizes'] = array_diff_key( $sizes, $light );
			wp_update_attachment_metadata( $id, $metadata );
			require_once ABSPATH . 'wp-admin/includes/image.php';
			wp_update_image_subsizes( $id );
		}
	}

	/**
	 * Files that were replaced, e.g. "large-1024x683.jpg".
	 *
	 * @param int $id The picture.
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_kept_files( int $id ): array {
		$kept = get_post_meta( $id, self::KEPT, true );
		return is_array( $kept ) ? array_filter( $kept, static fn( mixed $size ): bool => is_array( $size ) && isset( $size['file'] ) ) : array();
	}

	/**
	 * Keeps files that other ones replace, because articles can show them.
	 *
	 * @param int                                 $id    The picture.
	 * @param array<string, array<string, mixed>> $sizes Its files by size.
	 */
	public static function keep_files( int $id, array $sizes ): void {
		$kept = self::get_kept_files( $id );
		foreach ( $sizes as $name => $size ) {
			$kept[ "{$name}-{$size['width']}x{$size['height']}." . pathinfo( $size['file'], PATHINFO_EXTENSION ) ] = $size;
		}
		update_post_meta( $id, self::KEPT, wp_slash( $kept ) );
	}

	/**
	 * Notes that these files have got new names.
	 *
	 * @param int    $id    The picture.
	 * @param string $start Comes before each name.
	 */
	public static function rename_kept_files( int $id, string $start ): void {
		update_post_meta( $id, self::KEPT, wp_slash( array_map( static fn( array $size ): array => array( 'file' => $start . $size['file'] ) + $size, self::get_kept_files( $id ) ) ) );
	}

	/**
	 * The entry of a file that was replaced.
	 *
	 * @param int    $id  The picture.
	 * @param string $url Address in a text.
	 * @return array<string, mixed>|null
	 */
	private static function find_old_file( int $id, string $url ): ?array {
		$name = wp_basename( explode( '?', $url )[0] );
		foreach ( $id ? self::get_kept_files( $id ) : array() as $size ) {
			if ( $size['file'] === $name ) {
				return $size;
			}
		}
		return null;
	}

	/**
	 * Width and height of a file that was replaced. Without them, WordPress
	 * names no other files and the page jumps.
	 *
	 * @param int    $id  The picture.
	 * @param string $url Address in a text.
	 * @return array{int, int}|false
	 */
	private static function find_old_size( int $id, string $url ): array|false {
		$size = self::find_old_file( $id, $url );
		return $size ? array( (int) $size['width'], (int) $size['height'] ) : false;
	}

	/**
	 * Lets browsers choose only between light files, also in an older article.
	 *
	 * @param mixed  $metadata About the picture.
	 * @param mixed  $size     Width and height on the page.
	 * @param string $url      The file that the page names.
	 * @param int    $id       The picture.
	 */
	private static function choose_files( mixed $metadata, mixed $size, string $url, int $id ): mixed {
		if ( ! is_array( $metadata ) || ! is_array( $metadata['sizes'] ?? null ) || ! in_array( 'image/webp', array_column( $metadata['sizes'], 'mime-type' ), true ) ) {
			return $metadata;
		}
		$named = wp_basename( $url );
		foreach ( $metadata['sizes'] as $name => $file ) {
			if ( 'image/webp' !== ( $file['mime-type'] ?? '' ) && self::SMALL !== $name && $named !== $file['file'] ) {
				unset( $metadata['sizes'][ $name ] );
			}
		}
		// WordPress names other files only when it knows this one.
		if ( ! in_array( $named, array_column( $metadata['sizes'], 'file' ), true ) ) {
			$old = self::find_old_file( $id, $url );
			if ( $old ) {
				$metadata['sizes'][ self::OLD ] = $old;
			}
		}
		return $metadata;
	}

	/**
	 * Names the light file in the place of an old one, and no large PNG.
	 *
	 * @param mixed  $sources  Files by width.
	 * @param mixed  $size     Width and height on the page.
	 * @param string $url      The file that the page names.
	 * @param mixed  $metadata About the picture.
	 */
	private static function choose_sources( mixed $sources, mixed $size, string $url, mixed $metadata ): mixed {
		if ( ! is_array( $sources ) || ! is_array( $metadata ) ) {
			return $sources;
		}
		$old = $metadata['sizes'][ self::OLD ] ?? null;
		foreach ( $old ? $metadata['sizes'] : array() as $name => $file ) {
			$width = (int) $file['width'];
			if ( self::OLD !== $name && isset( $sources[ $width ] ) && $width === (int) $old['width'] && abs( $file['height'] - $old['height'] ) <= 1 ) {
				$sources[ $width ]['url'] = str_replace( $old['file'], $file['file'], $sources[ $width ]['url'] );
				break;
			}
		}
		$name = wp_basename( (string) ( $metadata['file'] ?? '' ) );
		if ( ! str_ends_with( strtolower( $name ), '.png' ) ) {
			return $sources;
		}
		$light = array_filter( $sources, static fn( array $source ): bool => $source['value'] >= self::ENOUGH_WIDTH && str_ends_with( $source['url'], '.webp' ) );
		$rest  = array_filter( $sources, static fn( array $source ): bool => wp_basename( $source['url'] ) !== $name );
		// WordPress names no files when there is only one.
		return $light && count( $rest ) > 1 ? $rest : $sources;
	}
}
