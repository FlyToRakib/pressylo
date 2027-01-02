<?php
/**
 * Fetches a picture from the internet.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\MediaLibrary;

use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Http\HttpClient;
use Pressylo\Platform\Http\OutsideRequestException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * It is checked like an upload: the content counts, not the name.
 */
final class RemotePicture {

	private const TYPES       = array(
		'image/jpeg' => 'jpg',
		'image/png'  => 'png',
		'image/webp' => 'webp',
		'image/gif'  => 'gif',
		'image/avif' => 'avif',
	);
	private const MOST_BYTES  = 15 * MB_IN_BYTES;
	private const MOST_PIXELS = 50_000_000;
	private const SECONDS     = 20;

	/**
	 * What is needed.
	 *
	 * @param HttpClient $http  Asks the server.
	 * @param MediaItems $items Saves credit and licence.
	 */
	public function __construct(
		private readonly HttpClient $http,
		private readonly MediaItems $items,
	) {
	}

	/**
	 * Fetches it into the media library.
	 *
	 * @param string               $url     Its address.
	 * @param array<string, mixed> $details Fields such as "credit", "licence" and "alt_text".
	 * @param int                  $user_id Whose file it is.
	 * @return int The file.
	 * @throws OutsideRequestException When it is no picture that can be used.
	 */
	public function fetch( string $url, array $details, int $user_id ): int {
		$answer = $this->http->request( 'picture_' . md5( (string) wp_parse_url( $url, PHP_URL_HOST ) ), 'GET', $url, array( 'Accept' => 'image/*' ), most_seconds: self::SECONDS, most_bytes: self::MOST_BYTES );
		if ( 200 !== $answer['status'] || strlen( $answer['body'] ) >= self::MOST_BYTES ) {
			throw new OutsideRequestException( esc_html__( 'The picture could not be fetched.', 'pressylo' ) );
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$file = wp_tempnam( 'pressylo-picture' );
		try {
			file_put_contents( $file, $answer['body'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- A temporary file.
			$size = wp_getimagesize( $file );
			$type = self::TYPES[ $size['mime'] ?? '' ] ?? '';
			if ( ! $size || '' === $type || $size[0] < 1 || $size[0] * $size[1] > self::MOST_PIXELS ) {
				throw new OutsideRequestException( esc_html__( 'This is not a picture that can be used.', 'pressylo' ) );
			}
			// WordPress makes the small sizes next, with as much memory as it may take for pictures.
			wp_raise_memory_limit( 'image' );
			if ( ! PictureMemory::has_room( $size[0], $size[1] ) ) {
				throw new OutsideRequestException( esc_html__( 'This picture is too large for the memory of the server.', 'pressylo' ) );
			}
			$name = sanitize_file_name( pathinfo( (string) wp_parse_url( $url, PHP_URL_PATH ), PATHINFO_FILENAME ) );
			$id   = media_handle_sideload(
				array(
					'name'     => ( '' === $name ? 'picture' : mb_substr( $name, 0, 80 ) ) . ".{$type}",
					'tmp_name' => $file,
				),
				0,
				null,
				array( 'post_author' => $user_id )
			);
		} finally {
			if ( file_exists( $file ) ) {
				wp_delete_file( $file );
			}
		}
		if ( is_wp_error( $id ) ) {
			throw new OutsideRequestException( esc_html( $id->get_error_message() ) );
		}
		$this->items->save( $this->items->find( array( $id ), AccessScope::everything() )[ $id ], $details );
		return $id;
	}
}
