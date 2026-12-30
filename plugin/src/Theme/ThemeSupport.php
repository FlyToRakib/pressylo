<?php
/**
 * What the present theme can show.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Theme;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Read from add_theme_support( 'pressylo', … ). The theme calls it on "init",
 * because its names are translated.
 */
final class ThemeSupport {

	/**
	 * Whether the theme was made for Pressylo.
	 */
	public static function is_declared(): bool {
		return current_theme_supports( 'pressylo' );
	}

	/**
	 * One part of what it declares.
	 *
	 * @param string $key E.g. "front_page_layouts".
	 * @return array<string, array<string, mixed>>
	 */
	private static function get( string $key ): array {
		$support = get_theme_support( 'pressylo' );
		$part    = is_array( $support ) && is_array( $support[0] ?? null ) ? $support[0][ $key ] ?? array() : array();
		return is_array( $part ) ? array_filter( $part, is_array( ... ) ) : array();
	}

	/**
	 * Layouts of the front page.
	 *
	 * @return array<string, array<string, mixed>> By name: "label" and "zones".
	 */
	public static function get_layouts(): array {
		return self::get( 'front_page_layouts' );
	}

	/**
	 * Layouts of section pages.
	 *
	 * @return array<string, array<string, mixed>> The same as for the front page.
	 */
	public static function get_section_layouts(): array {
		return self::get( 'section_layouts' );
	}

	/**
	 * Places for ads.
	 *
	 * @return array<string, array<string, mixed>> By key: "label", "sizes" and "largest" for "phone", "tablet" and "desktop".
	 */
	public static function get_ad_slots(): array {
		return self::get( 'ad_slots' );
	}

	/**
	 * Settings of the look.
	 *
	 * @return array<string, array<string, mixed>> By name: "label", "kind", "choices", "default" and "sets".
	 */
	public static function get_appearance_fields(): array {
		return self::get( 'appearance_fields' );
	}
}
