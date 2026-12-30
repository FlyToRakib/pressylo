<?php
/**
 * Front page of the newspaper. When a fixed page was chosen in the settings of
 * WordPress, that page is shown.
 *
 * @package Pressylo_Daily
 * @version 0.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! pressylo_daily_is_front_page() ) {
	load_template( is_home() ? get_home_template() : get_page_template() );
	return;
}

$pressylo_daily_page = pressylo_daily_get_front_page();

get_header();
echo '<h1 class="screen-reader-text">' . esc_html( pressylo_daily_get_publication()['name'] ) . '</h1>';
if ( empty( $pressylo_daily_page['zones']['lead_story']['articles'] ) ) {
	get_template_part( 'template-parts/front/empty' );
} else {
	$pressylo_daily_layout = sanitize_key( $pressylo_daily_page['layout'] );
	if ( false === get_template_part( 'template-parts/front/layout', $pressylo_daily_layout, $pressylo_daily_page ) ) {
		get_template_part( 'template-parts/front/layout', 'modern', $pressylo_daily_page );
	}
}
get_footer();
