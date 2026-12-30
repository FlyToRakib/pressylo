<?php
/**
 * A section with its parts.
 *
 * @package Pressylo_Daily
 * @version 0.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pressylo_daily_section = (int) get_queried_object_id();

get_header();
get_template_part(
	'template-parts/site/page-head',
	null,
	array(
		'title'       => single_cat_title( '', false ),
		'description' => category_description(),
		'links'       => pressylo_daily_get_parts_of_section( $pressylo_daily_section ),
		'can_follow'  => 'section',
	)
);
get_template_part( 'template-parts/site/list', null, array( 'has_lead' => true ) );
get_footer();
