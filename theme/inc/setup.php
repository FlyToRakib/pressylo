<?php
/**
 * What the theme supports.
 *
 * @package Pressylo_Daily
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Switches on functions of WordPress.
 */
function pressylo_daily_setup(): void {
	load_theme_textdomain( 'pressylo-daily', get_template_directory() . '/languages' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'editor-styles' );
	add_theme_support( 'customize-selective-refresh-widgets' );
	add_theme_support( 'post-formats', array( 'video', 'audio', 'gallery' ) );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 112,
			'width'       => 480,
			'flex-height' => true,
			'flex-width'  => true,
		)
	);
	add_theme_support(
		'starter-content',
		array(
			'posts'     => array( 'about', 'contact' ),
			'nav_menus' => array(
				'footer-1' => array(
					'name'  => _x( 'Footer', 'Theme starter content', 'pressylo-daily' ),
					'items' => array( 'page_about', 'page_contact' ),
				),
			),
		)
	);
	add_editor_style( array( 'assets/css/tokens.css', 'assets/css/editor.css' ) );

	add_image_size( 'pressylo-daily-lead', 1280, 720, true );
	add_image_size( 'pressylo-daily-card', 640, 360, true );
	add_image_size( 'pressylo-daily-small', 320, 180, true );
	add_image_size( 'pressylo-daily-square', 160, 160, true );
}
add_action( 'after_setup_theme', 'pressylo_daily_setup' );

/**
 * Tells WordPress how wide videos and pictures in a text may be.
 */
function pressylo_daily_set_content_width(): void {
	$GLOBALS['content_width'] = 728; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Name from WordPress.
}
add_action( 'after_setup_theme', 'pressylo_daily_set_content_width', 0 );

/**
 * Tells browsers how wide a picture in a text is, so they load no larger file.
 *
 * @param string $sizes What WordPress says: as wide as the file.
 * @param mixed  $size  Width and height of the file.
 */
function pressylo_daily_set_picture_width( string $sizes, mixed $size ): string {
	// The widest pictures in a text have 960 pixels.
	return doing_filter( 'the_content' ) && is_array( $size ) && $size[0] > 960 ? '(min-width: 992px) 960px, 100vw' : $sizes;
}
add_filter( 'wp_calculate_image_sizes', 'pressylo_daily_set_picture_width', 10, 2 );

/**
 * Places for menus. They wait for "init", because their names are translated.
 */
function pressylo_daily_register_menus(): void {
	register_nav_menus(
		array(
			'primary'  => __( 'Sections below the name', 'pressylo-daily' ),
			'footer-1' => __( 'Footer, first column', 'pressylo-daily' ),
			'footer-2' => __( 'Footer, second column', 'pressylo-daily' ),
			'footer-3' => __( 'Footer, third column', 'pressylo-daily' ),
			'legal'    => __( 'Last line', 'pressylo-daily' ),
			'social'   => __( 'Profiles in networks', 'pressylo-daily' ),
		)
	);
}
add_action( 'init', 'pressylo_daily_register_menus' );

/**
 * Places for widgets.
 *
 * The last one is not called "footer": WordPress would move the archives and categories of a new website there, beside our own lists.
 */
function pressylo_daily_register_widget_areas(): void {
	$areas = array(
		'article-side' => __( 'Beside an article', 'pressylo-daily' ),
		'list-side'    => __( 'Beside a list', 'pressylo-daily' ),
		'page-end'     => __( 'Footer', 'pressylo-daily' ),
	);
	foreach ( $areas as $id => $name ) {
		register_sidebar(
			array(
				'id'            => $id,
				'name'          => $name,
				'before_widget' => '<section id="%1$s" class="widget %2$s">',
				'after_widget'  => '</section>',
				'before_title'  => '<h2 class="widget-title">',
				'after_title'   => '</h2>',
			)
		);
	}
}
add_action( 'widgets_init', 'pressylo_daily_register_widget_areas' );

/**
 * A group for our page patterns. WordPress finds the files in "patterns" itself.
 */
function pressylo_daily_register_pattern_group(): void {
	register_block_pattern_category( 'pressylo-daily', array( 'label' => __( 'Newspaper pages', 'pressylo-daily' ) ) );
}
add_action( 'init', 'pressylo_daily_register_pattern_group' );

/**
 * Loads styles of a block only on pages that have it.
 */
add_filter( 'should_load_separate_core_block_assets', '__return_true' );
