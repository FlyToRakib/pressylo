<?php
/**
 * Own photos with the watermark of the newspaper.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Photocards;

use Pressylo\Modules\MediaLibrary\MediaDetailsRepository;
use Pressylo\Modules\MediaLibrary\MediaLicence;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Brand\Brand;
use Pressylo\Text\Drawing\TextPainter;
use Pressylo\Text\Font\FontSet;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only the sizes for display get it. The original stays as it is, so the mark
 * can be changed or taken away. Photos of others are never changed.
 */
final class MarkedPhotos {

	public const META = '_pressylo_watermark';

	/**
	 * Version of a photo whose files are not those that got the mark.
	 */
	private const CHANGED = 'changed';

	/**
	 * Smaller pictures stay without it: nobody could read it.
	 */
	private const LEAST_WIDTH = 640;

	/**
	 * How each kind of photo is saved. Drawings (PNG) are no photos.
	 */
	private const WRITERS = array(
		'image/jpeg' => 'imagejpeg',
		'image/webp' => 'imagewebp',
	);

	/**
	 * What is needed.
	 *
	 * @param Watermark              $watermark Draws it.
	 * @param Brand                  $brand     Its own pictures get none.
	 * @param MediaDetailsRepository $details   Tells whose photo it is.
	 */
	public function __construct(
		private readonly Watermark $watermark,
		private readonly Brand $brand,
		private readonly MediaDetailsRepository $details,
	) {
	}

	/**
	 * Sizes of a photo that have the mark.
	 *
	 * @param int $id The photo.
	 * @return array{version: string, sizes: list<string>}
	 */
	public static function read( int $id ): array {
		$saved = get_post_meta( $id, self::META, true );
		$saved = is_array( $saved ) ? $saved : array();
		return array(
			'version' => (string) ( $saved['version'] ?? '' ),
			'sizes'   => array_values( array_map( strval( ... ), (array) ( $saved['sizes'] ?? array() ) ) ),
		);
	}

	/**
	 * Notes that files of a photo have changed. All of them are cut clean before
	 * they get the mark, so none gets it twice.
	 *
	 * @param int $id The photo.
	 * @return bool Whether it had the mark.
	 */
	public static function forget_version( int $id ): bool {
		$saved = self::read( $id );
		if ( '' === $saved['version'] ) {
			return false;
		}
		update_post_meta( $id, self::META, array( 'version' => self::CHANGED ) + $saved );
		return true;
	}

	/**
	 * Makes a photo look as the newspaper wants it now.
	 *
	 * @param int $id The photo.
	 */
	public function renew( int $id ): void {
		$wanted = $this->is_wanted( $id ) ? $this->watermark->get_version() : '';
		$saved  = self::read( $id );
		if ( $wanted === $saved['version'] ) {
			return;
		}
		$metadata = wp_get_attachment_metadata( $id );
		$path     = (string) wp_get_original_image_path( $id );
		if ( ! is_array( $metadata ) || empty( $metadata['sizes'] ) || ! is_file( $path ) || ! CardPainter::can_draw() ) {
			return;
		}
		$sizes = array_intersect_key( wp_get_registered_image_subsizes(), $this->find_sizes( $metadata ) );
		$clean = $saved['sizes'] ? $this->cut_again( $path, $sizes, $metadata ) : array_keys( $sizes );
		if ( '' === $wanted ) {
			delete_post_meta( max( 1, $id ), self::META );
			return;
		}
		$folder = dirname( (string) get_attached_file( $id ) );
		$marked = array_values( array_filter( $clean, fn( string $name ): bool => $this->mark( "{$folder}/{$metadata['sizes'][ $name ]['file']}", $metadata['sizes'][ $name ]['mime-type'] ) ) );
		update_post_meta(
			$id,
			self::META,
			array(
				'version' => $wanted,
				'sizes'   => $marked,
			)
		);
	}

	/**
	 * Leaves out files without the mark, where a browser could choose them.
	 *
	 * @param mixed                $sources  Files by width.
	 * @param int                  $id       The photo.
	 * @param array<string, mixed> $metadata Its sizes.
	 */
	public static function choose_sources( mixed $sources, int $id, array $metadata ): mixed {
		$names = is_array( $sources ) ? self::read( $id )['sizes'] : array();
		if ( ! $names ) {
			return $sources;
		}
		$files = array_column( array_intersect_key( $metadata['sizes'] ?? array(), array_flip( $names ) ), 'file' );
		return array_filter( $sources, static fn( array $source ): bool => $source['value'] < self::LEAST_WIDTH || in_array( wp_basename( $source['url'] ), $files, true ) );
	}

	/**
	 * Whether this photo is our own and the newspaper wants the mark.
	 *
	 * @param int $id The photo.
	 */
	private function is_wanted( int $id ): bool {
		if ( ! $this->watermark->is_on_photos() || in_array( $id, $this->brand->get_picture_ids(), true ) ) {
			return false;
		}
		$found = $this->details->find_by_attachments( array( $id ), AccessScope::everything() );
		return MediaLicence::Own->value === ( $found[ $id ]['licence'] ?? '' );
	}

	/**
	 * Large sizes, without those for search engines and shared links.
	 *
	 * @param array<string, mixed> $metadata About the photo.
	 * @return array<string, array<string, mixed>>
	 */
	private function find_sizes( array $metadata ): array {
		// A drawing has light files, too.
		$is_drawing = str_ends_with( strtolower( (string) ( $metadata['file'] ?? '' ) ), '.png' );
		return array_filter(
			$is_drawing ? array() : $metadata['sizes'] ?? array(),
			static fn( array $size, string $name ): bool => $size['width'] >= self::LEAST_WIDTH && isset( self::WRITERS[ $size['mime-type'] ?? '' ] ) && ! in_array( $name, array( 'pressylo-wide', 'pressylo-standard', 'pressylo-square' ), true ),
			ARRAY_FILTER_USE_BOTH
		);
	}

	/**
	 * Cuts sizes from the original again. Their names stay the same.
	 *
	 * @param string                              $path     The original.
	 * @param array<string, array<string, mixed>> $sizes    What WordPress knows about them.
	 * @phpstan-param array<string, array{width: int, height: int, crop?: array<int, string>|bool}> $sizes
	 * @param array<string, mixed>                $metadata About the photo.
	 * @return list<string> Sizes that are clean now.
	 */
	private function cut_again( string $path, array $sizes, array $metadata ): array {
		$editor = wp_get_image_editor( $path );
		if ( is_wp_error( $editor ) ) {
			return array();
		}
		$editor->maybe_exif_rotate();
		$made = array();
		foreach ( $sizes as $name => $size ) {
			// An older photo has JPEG files where a new one has WebP. Each keeps its format.
			$type  = $metadata['sizes'][ $name ]['mime-type'];
			$keep  = static fn(): array => array( (string) wp_get_image_mime( $path ) => $type );
			add_filter( 'image_editor_output_format', $keep, 20 );
			$made += $editor->multi_resize( array( $name => $size ) );
			remove_filter( 'image_editor_output_format', $keep, 20 );
		}
		return array_keys( array_filter( $made, static fn( array $size, string $name ): bool => $size['file'] === $metadata['sizes'][ $name ]['file'], ARRAY_FILTER_USE_BOTH ) );
	}

	/**
	 * Draws the mark on one file.
	 *
	 * @param string $path The file.
	 * @param string $type Its type.
	 */
	private function mark( string $path, string $type ): bool {
		$size  = is_file( $path ) ? wp_getimagesize( $path ) : false;
		$write = self::WRITERS[ $type ] ?? '';
		if ( ! $size || ! function_exists( $write ) ) {
			return false;
		}
		wp_raise_memory_limit( 'image' );
		$fonts = FontSet::standard();
		$photo = @imagecreatefromstring( (string) file_get_contents( $path ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A broken file on this server only stays without the mark.
		if ( ! $photo || $fonts->find_missing( $this->brand->get_name() ) ) {
			return false;
		}
		$canvas = new CardCanvas( max( 1, imagesx( $photo ) ), max( 1, imagesy( $photo ) ), false, $fonts, new TextPainter() );
		imagecopy( $canvas->image, $photo, 0, 0, 0, 0, $canvas->width, $canvas->height );
		$this->watermark->draw( $canvas, 0, 0, $canvas->width, $canvas->height );
		return $write( $canvas->image, $path, 84 );
	}
}
