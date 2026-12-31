<?php
/**
 * A topic.
 *
 * @package Pressylo_Daily
 * @version 1.0.0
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
		'feed_url'    => (string) get_tag_feed_link( (int) get_queried_object_id() ),
	)
);
get_template_part( 'template-parts/site/list', null, array( 'has_section' => true ) );
get_footer();
