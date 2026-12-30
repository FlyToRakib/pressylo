<?php
/**
 * Loads the parts of the theme.
 *
 * @package Pressylo_Daily
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

foreach ( array( 'setup', 'support', 'assets', 'fallback', 'contract', 'template-tags', 'appearance', 'menus', 'plugin-notice' ) as $pressylo_daily_part ) {
	require get_template_directory() . "/inc/{$pressylo_daily_part}.php";
}
