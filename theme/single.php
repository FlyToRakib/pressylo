<?php
/**
 * An article.
 *
 * @package Pressylo_Daily
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
while ( have_posts() ) {
	the_post();
	/** Before an article. */
	do_action( 'pressylo_daily_before_article' );

	get_template_part( 'template-parts/article/article', null, array( 'article' => pressylo_daily_get_article() ) );

	/** After an article. */
	do_action( 'pressylo_daily_after_article' );

	get_template_part( 'template-parts/article/more', null, array( 'id' => get_the_ID() ) );
}
get_footer();
