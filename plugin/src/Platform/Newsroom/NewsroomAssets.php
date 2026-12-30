<?php
/**
 * Built scripts and styles of the Newsroom.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Newsroom;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Prints one bundle together with what it needs from WordPress, and nothing
 * that a theme or another plugin has added.
 */
final class NewsroomAssets {

	/**
	 * Names of the scripts and styles of this page.
	 *
	 * @var list<string>
	 */
	private array $bundles = array();

	/**
	 * What is needed.
	 *
	 * @param NewsroomAddress $address Where the Newsroom is.
	 */
	public function __construct( private readonly NewsroomAddress $address ) {
	}

	/**
	 * Other addresses of this website from which files come, e.g. a CDN.
	 *
	 * @return list<string>
	 */
	public function get_origins(): array {
		$home    = self::get_origin( home_url() );
		$origins = array_map( self::get_origin( ... ), array( plugins_url( '', PRESSYLO_FILE ), includes_url(), wp_get_upload_dir()['baseurl'] ) );
		return array_values( array_unique( array_diff( $origins, array( $home, '' ) ) ) );
	}

	/**
	 * Makes the files of a page ready.
	 *
	 * @param string       $name        "app", "sign-in" or "reader-security".
	 * @param string       $script_key  Allows these scripts to run.
	 * @param string       $css         More rules, e.g. the colors of the publication.
	 * @param list<string> $first_files Files of WordPress that come before.
	 */
	public function prepare( string $name, string $script_key, string $css, array $first_files = array() ): void {
		$bundle = "pressylo-{$name}";
		$this->register( $name );
		/**
		 * The app's files are ready. An add-on adds its own scripts here, with
		 * "pressylo-app" as what they need.
		 *
		 * @param string $bundle "pressylo-app", "pressylo-sign-in" or "pressylo-reader-security".
		 */
		do_action( 'pressylo_newsroom_assets', $bundle );
		$added         = wp_scripts()->registered[ $bundle ]->extra['pressylo_add_ons'] ?? array();
		$this->bundles = array( ...$first_files, $bundle, ...array_values( array_filter( (array) $added, 'is_string' ) ) );
		wp_add_inline_style( $bundle, $css );
		$add_key = static fn( array $attributes ): array => array( 'nonce' => $script_key ) + $attributes;
		add_filter( 'wp_script_attributes', $add_key );
		add_filter( 'wp_inline_script_attributes', $add_key );
	}

	/**
	 * Prints only our own styles. What themes and plugins added stays away.
	 */
	public function print_styles(): void {
		if ( in_array( 'wp-block-library', $this->bundles, true ) ) {
			// WordPress's rules for its own screens stay weaker than ours.
			wp_register_style( 'pressylo-layers', false, array(), PRESSYLO_VERSION );
			wp_add_inline_style( 'pressylo-layers', '@layer properties, theme, base, wp-admin, components, utilities;' );
			wp_styles()->do_items( array( 'pressylo-layers' ) );
			add_filter( 'style_loader_tag', self::put_into_layer( ... ), 10, 3 );
		}
		wp_styles()->do_items( array_values( array_filter( $this->bundles, static fn( string $bundle ): bool => wp_style_is( $bundle, 'registered' ) ) ) );
	}

	/**
	 * Prints only our own scripts, and the words of the language before them.
	 */
	public function print_scripts(): void {
		if ( in_array( 'wp-block-library', $this->bundles, true ) ) {
			// Some blocks load a part of themselves when they are used.
			// WordPress looks for these parts only among scripts that are queued.
			wp_scripts()->enqueue( $this->bundles );
			wp_script_modules()->print_import_map();
		}
		$locale = determine_locale();
		if ( 'en_US' !== $locale && NewsroomTranslations::get_version( $locale ) ) {
			wp_scripts()->do_items( array( 'wp-i18n' ) );
			wp_print_script_tag( array( 'src' => esc_url( $this->get_translations_url( $locale ) ) ) );
		}
		wp_scripts()->do_items( $this->bundles );
	}

	/**
	 * Gives a file of WordPress its place among our rules. A link cannot name a
	 * layer, so this one tag of WordPress becomes a rule.
	 *
	 * @param string $tag    What WordPress would print.
	 * @param string $handle Name of the file.
	 * @param string $url    Its address.
	 */
	private static function put_into_layer( string $tag, string $handle, string $url ): string {
		return str_starts_with( $handle, 'pressylo' ) ? $tag : sprintf( "<style>@import url(\"%s\") layer(wp-admin);</style>\n", esc_url( $url ) );
	}

	/**
	 * Registers a bundle.
	 *
	 * @param string $name "app", "sign-in" or "reader-security".
	 */
	private function register( string $name ): void {
		$directory = dirname( PRESSYLO_FILE ) . '/build';
		$file      = "{$directory}/{$name}.asset.php";
		$built     = is_readable( $file ) ? require $file : array(
			'dependencies' => array(),
			'version'      => PRESSYLO_VERSION,
		);
		wp_register_script( "pressylo-{$name}", plugins_url( 'build', PRESSYLO_FILE ) . "/{$name}.js", $built['dependencies'], $built['version'], true );
		wp_register_style( "pressylo-{$name}", plugins_url( 'build', PRESSYLO_FILE ) . "/{$name}.css", array(), $built['version'] );
		wp_style_add_data( "pressylo-{$name}", 'rtl', 'replace' );
	}

	/**
	 * Address of the words in one language.
	 *
	 * @param string $locale E.g. "bn_BD".
	 */
	private function get_translations_url( string $locale ): string {
		return add_query_arg( 'version', NewsroomTranslations::get_version( $locale ), $this->address->get_url( "login/words/{$locale}" ) );
	}

	/**
	 * Protocol and host of an address.
	 *
	 * @param string $url Complete address.
	 */
	private static function get_origin( string $url ): string {
		$parts = wp_parse_url( $url );
		return isset( $parts['scheme'], $parts['host'] ) ? "{$parts['scheme']}://{$parts['host']}" . ( isset( $parts['port'] ) ? ":{$parts['port']}" : '' ) : '';
	}
}
