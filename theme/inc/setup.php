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
	add_theme_support( 'title-tag' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 112,
			'width'       => 480,
			'flex-height' => true,
			'flex-width'  => true,
		)
	);
}
add_action( 'after_setup_theme', 'pressylo_daily_setup' );

/**
 * Loads the style file.
 */
function pressylo_daily_enqueue_styles(): void {
	wp_enqueue_style( 'pressylo-daily', get_template_directory_uri() . '/style.css', array(), (string) wp_get_theme( 'pressylo-daily' )->get( 'Version' ) );
}
add_action( 'wp_enqueue_scripts', 'pressylo_daily_enqueue_styles' );
