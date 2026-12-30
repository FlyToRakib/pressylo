<?php
/**
 * An author with all articles.
 *
 * @package Pressylo_Daily
 * @version 0.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pressylo_daily_author = pressylo_daily_get_author();

get_header();
if ( $pressylo_daily_author ) {
	get_template_part( 'template-parts/site/author-head', null, array( 'author' => $pressylo_daily_author ) );
} else {
	get_template_part( 'template-parts/site/page-head', null, array( 'title' => get_the_archive_title() ) );
}
get_template_part( 'template-parts/site/list', null, array( 'has_section' => true ) );
get_footer();
