<?php
/**
 * Articles of a year, month or day, with a way to other days.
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
		'title' => esc_html( pressylo_daily_name_period() ),
		'links' => pressylo_daily_get_near_periods(),
	)
);
get_template_part( 'template-parts/site/list', null, array( 'has_section' => true ) );
$pressylo_daily_month = pressylo_daily_get_article_days();
if ( $pressylo_daily_month['days'] ) {
	echo '<div class="pressylo-daily-wide pressylo-daily-block">';
	pressylo_daily_show_calendar( $pressylo_daily_month['month'], $pressylo_daily_month['days'] );
	echo '</div>';
}
get_footer();
