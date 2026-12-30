<?php
/**
 * Pictures in the shapes that search engines want.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Seo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Google asks for 16:9, 4:3 and 1:1. WordPress cuts them when a picture is
 * uploaded. An older picture is used as it is.
 */
final class ShareImages {

	public const WIDE = 'pressylo-wide';

	/**
	 * Width and height by name.
	 */
	private const SIZES = array(
		self::WIDE          => array( 1200, 675 ),
		'pressylo-standard' => array( 1200, 900 ),
		'pressylo-square'   => array( 1200, 1200 ),
	);

	/**
	 * Tells WordPress to cut them.
	 */
	public static function register(): void {
		foreach ( self::SIZES as $name => list( $width, $height ) ) {
			add_image_size( $name, $width, $height, true );
		}
	}

	/**
	 * One picture for cards of social networks.
	 *
	 * @param int $id The picture.
	 * @return array{url: string, width: int, height: int, alt: string}|null
	 */
	public static function get_card( int $id ): ?array {
		$image = $id ? wp_get_attachment_image_src( $id, self::WIDE ) : false;
		return $image ? array(
			'url'    => $image[0],
			'width'  => (int) $image[1],
			'height' => (int) $image[2],
			'alt'    => trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ),
		) : null;
	}

	/**
	 * All shapes for the article data.
	 *
	 * @param int    $id     The picture.
	 * @param string $credit Who made it.
	 * @return list<array<string, mixed>>
	 */
	public static function describe( int $id, string $credit = '' ): array {
		$images = array();
		foreach ( $id ? array_keys( self::SIZES ) : array() as $size ) {
			$image = wp_get_attachment_image_src( $id, $size );
			if ( $image && ! isset( $images[ $image[0] ] ) ) {
				$images[ $image[0] ] = array_filter(
					array(
						'@type'      => 'ImageObject',
						'url'        => $image[0],
						'width'      => (int) $image[1],
						'height'     => (int) $image[2],
						'creditText' => $credit,
					)
				);
			}
		}
		return array_values( $images );
	}
}
