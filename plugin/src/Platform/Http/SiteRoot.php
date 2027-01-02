<?php
/**
 * The folder that the domain shows.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Http;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WordPress may lie in a folder of its own while the website runs at the
 * domain. Files such as robots.txt are read one or more folders above then.
 */
final class SiteRoot {

	/**
	 * Path of a file there. WordPress's get_home_path() knows it only in wp-admin.
	 *
	 * @param string $name E.g. "robots.txt".
	 */
	public static function get_path( string $name ): string {
		$home   = self::read_folder( home_url() );
		$own    = self::read_folder( site_url() );
		$root   = wp_normalize_path( ABSPATH );
		$deeper = str_starts_with( $own, $home ) ? substr( $own, strlen( $home ) ) : '';
		if ( '' !== $deeper && str_ends_with( $root, "/{$deeper}" ) ) {
			$root = substr( $root, 0, -strlen( $deeper ) );
		}
		return $root . $name;
	}

	/**
	 * The folder in an address.
	 *
	 * @param string $address E.g. "https://example.com/news".
	 * @return string E.g. "news/". Empty at the beginning of the domain.
	 */
	private static function read_folder( string $address ): string {
		$path = trim( (string) wp_parse_url( $address, PHP_URL_PATH ), '/' );
		return '' === $path ? '' : "{$path}/";
	}
}
