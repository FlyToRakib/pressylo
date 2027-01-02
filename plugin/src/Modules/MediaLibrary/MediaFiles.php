<?php
/**
 * The files that belong to one entry of the library.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\MediaLibrary;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A picture has one file for each size. Paths begin in the folder for uploads.
 */
final class MediaFiles {

	/**
	 * What is needed.
	 *
	 * @param string                $path      The main file.
	 * @param string                $mime_type E.g. "image/jpeg".
	 * @param array<string, mixed>  $metadata  From WordPress.
	 * @param array<string, string> $sizes     Further files by size.
	 * @param array<string, string> $kept      Size of each file that was replaced. Articles can still show it.
	 */
	private function __construct(
		public readonly string $path,
		private readonly string $mime_type,
		private readonly array $metadata,
		private readonly array $sizes,
		private readonly array $kept,
	) {
	}

	/**
	 * Files of an entry.
	 *
	 * @param int $id The entry.
	 */
	public static function read( int $id ): self {
		$path     = (string) get_post_meta( $id, '_wp_attached_file', true );
		$metadata = wp_get_attachment_metadata( $id, true );
		$metadata = is_array( $metadata ) ? $metadata : array();
		$folder   = str_contains( $path, '/' ) ? dirname( $path ) . '/' : '';
		$sizes    = array_map( static fn( array $size ): string => $folder . $size['file'], array_filter( $metadata['sizes'] ?? array(), static fn( mixed $size ): bool => is_array( $size ) && isset( $size['file'] ) ) );
		if ( isset( $metadata['original_image'] ) ) {
			$sizes['original_image'] = $folder . $metadata['original_image'];
		}
		$kept = array();
		foreach ( WebsitePictures::get_kept_files( $id ) as $name => $size ) {
			// "large-1024x683.jpg" is an old file of "large".
			$kept[ $folder . $size['file'] ] = (string) preg_replace( '/-[^-]+$/', '', $name );
		}
		return new self( $path, (string) get_post_mime_type( $id ), $metadata, $sizes, $kept );
	}

	/**
	 * Paths of all its files.
	 *
	 * @return list<string>
	 */
	public function get_paths(): array {
		return array_values( array_unique( array_filter( array( $this->path, ...array_values( $this->sizes ), ...array_keys( $this->kept ) ) ) ) );
	}

	/**
	 * Gives these files to another entry.
	 *
	 * @param positive-int $id The entry.
	 */
	public function assign_to( int $id ): void {
		update_post_meta( $id, '_wp_attached_file', wp_slash( $this->path ) );
		wp_update_attachment_metadata( $id, $this->metadata );
		delete_post_meta( $id, '_wp_attachment_backup_sizes' );
		wp_update_post(
			array(
				'ID'             => $id,
				'post_mime_type' => $this->mime_type,
			)
		);
	}

	/**
	 * New path for each old one. A size that is missing becomes the main file.
	 *
	 * @param self $others Files that come instead.
	 * @return array<string, string>
	 */
	public function map_to( self $others ): array {
		$paths = array( $this->path => $others->path );
		foreach ( $this->kept as $path => $name ) {
			$paths[ $path ] = $others->sizes[ $name ] ?? $others->path;
		}
		foreach ( $this->sizes as $name => $path ) {
			$paths[ $path ] = $others->sizes[ $name ] ?? $others->path;
		}
		unset( $paths[''] );
		return $paths;
	}
}
