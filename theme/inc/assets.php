<?php
/**
 * Style files and scripts, each only where it is needed.
 *
 * @package Pressylo_Daily
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds one style file. Small ones are printed into the page by WordPress.
 *
 * @param string   $name  Name of the file.
 * @param string[] $needs Files before it.
 */
function pressylo_daily_enqueue_style( string $name, array $needs = array() ): void {
	$path = "/assets/css/{$name}.css";
	wp_enqueue_style( "pressylo-daily-{$name}", get_template_directory_uri() . $path, array_map( static fn( string $need ): string => "pressylo-daily-{$need}", $needs ), pressylo_daily_get_version() );
	wp_style_add_data( "pressylo-daily-{$name}", 'path', get_template_directory() . $path );
}

/**
 * Adds one script.
 *
 * @param string $name Name of the file.
 */
function pressylo_daily_enqueue_script( string $name ): void {
	wp_enqueue_script(
		"pressylo-daily-{$name}",
		get_template_directory_uri() . "/assets/js/{$name}.js",
		array(),
		pressylo_daily_get_version(),
		array( 'strategy' => 'defer' )
	);
}

/**
 * Version of this theme, also when a child theme is used.
 */
function pressylo_daily_get_version(): string {
	return (string) wp_get_theme( get_template() )->get( 'Version' );
}

/**
 * Loads what the page needs.
 */
function pressylo_daily_enqueue_assets(): void {
	pressylo_daily_enqueue_style( 'tokens' );
	wp_add_inline_style( 'pressylo-daily-tokens', pressylo_daily_write_variables() );
	pressylo_daily_enqueue_style( 'base', array( 'tokens' ) );
	pressylo_daily_enqueue_script( 'site' );
	if ( is_singular() ) {
		pressylo_daily_enqueue_style( 'article', array( 'base' ) );
		pressylo_daily_enqueue_script( 'article' );
		if ( comments_open() && get_option( 'thread_comments' ) ) {
			wp_enqueue_script( 'comment-reply' );
		}
	} elseif ( pressylo_daily_is_front_page() ) {
		pressylo_daily_enqueue_style( 'front', array( 'base' ) );
	} else {
		if ( is_category() || 'coverage' === ( pressylo_daily_ask_plugin( 'page' )['key'] ?? '' ) ) {
			pressylo_daily_enqueue_style( 'front', array( 'base' ) );
		}
		if ( ! empty( pressylo_daily_ask_plugin( 'page' )['edition'] ) ) {
			pressylo_daily_enqueue_script( 'epaper' );
		}
		if ( 'epaper' === ( pressylo_daily_ask_plugin( 'page' )['key'] ?? '' ) ) {
			pressylo_daily_enqueue_style( 'epaper', array( 'base' ) );
		}
		pressylo_daily_enqueue_script( 'load-more' );
	}
	wp_localize_script(
		'pressylo-daily-site',
		'pressyloDaily',
		array(
			'timeZone' => wp_timezone_string(),
			'words'    => array(
				'loadMore'     => __( 'Load more', 'pressylo-daily' ),
				'loading'      => __( 'Loading…', 'pressylo-daily' ),
				'copied'       => __( 'Link copied', 'pressylo-daily' ),
				'closeWindow'  => __( 'Close', 'pressylo-daily' ),
				'nextPage'     => __( 'Next page', 'pressylo-daily' ),
				'previousPage' => __( 'Previous page', 'pressylo-daily' ),
				'zoomPage'     => __( 'Larger', 'pressylo-daily' ),
			),
		)
	);
	if ( is_child_theme() ) {
		wp_enqueue_style( 'pressylo-daily-child', get_stylesheet_uri(), array( 'pressylo-daily-base' ), (string) wp_get_theme()->get( 'Version' ) );
	}
}
add_action( 'wp_enqueue_scripts', 'pressylo_daily_enqueue_assets' );

/**
 * Fonts that this page needs at once, so words do not change their form.
 */
function pressylo_daily_preload_fonts(): void {
	$is_latin = 1 !== preg_match( '/^(bn|ar|fa|ur|hi|zh|ja|ko|th|he)/', determine_locale() );
	$files    = $is_latin ? array_unique( array( pressylo_daily_get_setting( 'headline_font' ), 'sans' ) ) : array();
	foreach ( $files as $font ) {
		printf(
			'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
			esc_url( get_template_directory_uri() . '/assets/fonts/' . ( 'serif' === $font ? 'source-serif-4' : 'inter' ) . '-latin-wght-normal.woff2' )
		);
	}
}
add_action( 'wp_head', 'pressylo_daily_preload_fonts', 2 );
