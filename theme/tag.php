<?php
/**
 * A topic.
 *
 * @package Pressylo_Daily
 * @version 0.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
get_template_part(
	'template-parts/site/page-head',
	null,
	array(
		'title'       => single_tag_title( '', false ),
		'description' => tag_description(),
		'can_follow'  => 'topic',
	)
);
get_template_part( 'template-parts/site/list', null, array( 'has_section' => true ) );
get_footer();
