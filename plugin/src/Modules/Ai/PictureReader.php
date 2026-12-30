<?php
/**
 * Pictures for AI services.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A small copy is enough, and costs less.
 */
final class PictureReader {

	private const KINDS      = array( 'image/jpeg', 'image/png', 'image/webp', 'image/gif' );
	private const MOST_BYTES = 4 * MB_IN_BYTES;

	/**
	 * A picture.
	 *
	 * @param int $id File of the media library.
	 * @return array{mime_type: string, data: string}|null Null when it cannot be sent.
	 */
	public function read( int $id ): ?array {
		$file  = (string) get_attached_file( $id );
		$small = image_get_intermediate_size( $id, 'large' );
		$path  = is_array( $small ) && ! empty( $small['path'] ) ? path_join( wp_upload_dir()['basedir'], $small['path'] ) : $file;
		$path  = is_file( $path ) ? $path : $file;
		$kind  = is_file( $path ) ? (string) wp_get_image_mime( $path ) : '';
		if ( ! in_array( $kind, self::KINDS, true ) || filesize( $path ) > self::MOST_BYTES ) {
			return null;
		}
		return array(
			'mime_type' => $kind,
			'data'      => base64_encode( (string) file_get_contents( $path ) ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode, WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A file of the media library, sent as services want it.
		);
	}
}
