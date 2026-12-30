<?php
/**
 * Other plugins for search engines.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Seo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * When one of them is on, it prints titles, descriptions and article data, and
 * we do not. So nothing stands on a page twice.
 */
final class OtherSeoPlugins {

	/**
	 * A constant or class that each one has.
	 */
	private const SIGNS = array(
		'WPSEO_VERSION'             => 'Yoast SEO',
		'RANK_MATH_VERSION'         => 'Rank Math',
		'AIOSEO_VERSION'            => 'All in One SEO',
		'SEOPRESS_VERSION'          => 'SEOPress',
		'THE_SEO_FRAMEWORK_VERSION' => 'The SEO Framework',
		'SLIM_SEO_VER'              => 'Slim SEO',
	);

	/**
	 * Name of the one that is on. Empty for none.
	 */
	public static function find(): string {
		foreach ( self::SIGNS as $constant => $label ) {
			if ( defined( $constant ) ) {
				return $label;
			}
		}
		return '';
	}
}
