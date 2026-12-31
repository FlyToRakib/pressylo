<?php
/**
 * A section with its parts.
 *
 * @package Pressylo_Daily
 * @version 1.0.0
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
		'has_sponsor' => true,
		'feed_url'    => (string) get_category_feed_link( $pressylo_daily_section ),
	)
);
$pressylo_daily_top   = is_paged() ? array( 'zones' => array() ) : pressylo_daily_get_section_page( $pressylo_daily_section );
$pressylo_daily_shown = array_merge( array(), ...array_values( array_column( $pressylo_daily_top['zones'], 'articles' ) ) );
if ( count( $pressylo_daily_shown ) >= 4 ) {
	get_template_part( 'template-parts/site/section-top', null, $pressylo_daily_top );
	get_template_part( 'template-parts/site/list', null, array( 'without' => $pressylo_daily_shown ) );
} else {
	get_template_part( 'template-parts/site/list', null, array( 'has_lead' => true ) );
}
get_footer();
