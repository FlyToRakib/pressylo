<?php
/**
 * Shows what no other file shows.
 *
 * @package Pressylo_Daily
 * @version 0.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
get_template_part( 'template-parts/site/page-head', null, array( 'title' => esc_html( pressylo_daily_get_publication()['name'] ) ) );
get_template_part( 'template-parts/site/list', null, array( 'has_section' => true ) );
get_footer();
