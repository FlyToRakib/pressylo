<?php
/**
 * Who makes pictures smaller and loads them late.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\PageCache;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only one may do each work. Two at once make pages slower or break pictures.
 */
final class PictureWork {

	/**
	 * Plugins by folder. LiteSpeed Cache does both only when it is switched on there.
	 */
	private const CONVERTERS = array(
		'ewww-image-optimizer'       => 'EWWW Image Optimizer',
		'imagify'                    => 'Imagify',
		'shortpixel-image-optimiser' => 'ShortPixel',
		'wp-smushit'                 => 'Smush',
		'webp-converter-for-media'   => 'Converter for Media',
		'webp-express'               => 'WebP Express',
	);
	private const LOADERS    = array(
		'a3-lazy-load'                   => 'a3 Lazy Load',
		'rocket-lazy-load'               => 'LazyLoad',
		'lazy-loading-responsive-images' => 'Lazy Loader',
	);

	/**
	 * Who does which work.
	 *
	 * @return list<array{work: string, by: list<string>}> "smaller" and "late". WordPress does it when nobody else does.
	 */
	public static function find(): array {
		$folders = array_map( static fn( mixed $file ): string => explode( '/', (string) $file )[0], (array) get_option( 'active_plugins', array() ) );
		$light   = in_array( 'litespeed-cache', $folders, true );
		$smaller = array_values( array_intersect_key( self::CONVERTERS, array_flip( $folders ) ) );
		$late    = array_values( array_intersect_key( self::LOADERS, array_flip( $folders ) ) );
		if ( $light && get_option( 'litespeed.conf.img_optm-auto' ) ) {
			$smaller[] = 'LiteSpeed Cache';
		}
		/**
		 * Whether a part of Pressylo makes pictures smaller.
		 *
		 * @since 1.0.0
		 *
		 * @param bool $is_done True when one does.
		 */
		if ( apply_filters( 'pressylo_makes_pictures_smaller', false ) ) {
			$smaller[] = 'Pressylo';
		}
		if ( $light && get_option( 'litespeed.conf.media-lazy' ) ) {
			$late[] = 'LiteSpeed Cache';
		}
		return array(
			array(
				'work' => 'smaller',
				'by'   => $smaller ? $smaller : array( 'WordPress' ),
			),
			array(
				'work' => 'late',
				'by'   => $late ? $late : array( 'WordPress' ),
			),
		);
	}

	/**
	 * Work that is done two times.
	 *
	 * @return list<string> Sentences for the owner.
	 */
	public static function find_problems(): array {
		$problems = array();
		foreach ( self::find() as $entry ) {
			if ( count( $entry['by'] ) > 1 ) {
				/* translators: %s: names of plugins. */
				$problems[] = sprintf( 'late' === $entry['work'] ? __( 'Two plugins load pictures late: %s. Switch it off in all but one.', 'pressylo' ) : __( 'Two plugins make pictures smaller: %s. Switch it off in all but one.', 'pressylo' ), implode( ', ', $entry['by'] ) );
			}
		}
		return $problems;
	}
}
