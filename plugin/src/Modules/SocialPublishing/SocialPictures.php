<?php
/**
 * Photos for posts.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\SocialPublishing;

use Pressylo\Modules\MediaLibrary\WebsitePictures;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A size that every network takes.
 */
final class SocialPictures {

	/**
	 * The photo of an article.
	 *
	 * @param int $id Its id, or 0.
	 * @return array{url: string, path: string} Empty texts for none.
	 */
	public static function find( int $id ): array {
		$url  = $id ? wp_get_attachment_image_url( $id, WebsitePictures::find_post_size( $id ) ) : false;
		$full = $id ? get_attached_file( $id ) : false;
		if ( ! $url || ! $full ) {
			return array(
				'url'  => '',
				'path' => '',
			);
		}
		$path = dirname( $full ) . '/' . wp_basename( (string) wp_parse_url( $url, PHP_URL_PATH ) );
		return array(
			'url'  => $url,
			'path' => is_file( $path ) ? $path : $full,
		);
	}
}
