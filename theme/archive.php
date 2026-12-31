<?php
/**
 * Any other list.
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
		'title'       => get_the_archive_title(),
		'description' => get_the_archive_description(),
	)
);
get_template_part( 'template-parts/site/list', null, array( 'has_section' => true ) );
get_footer();
