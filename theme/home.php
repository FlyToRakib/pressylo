<?php
/**
 * The newest articles.
 *
 * @package Pressylo_Daily
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pressylo_daily_page = (int) get_option( 'page_for_posts' );

get_header();
get_template_part( 'template-parts/site/page-head', null, array( 'title' => $pressylo_daily_page && ! is_front_page() ? get_the_title( $pressylo_daily_page ) : esc_html__( 'Latest', 'pressylo-daily' ) ) );
get_template_part( 'template-parts/site/list', null, array( 'has_section' => true ) );
get_footer();
