<?php
/**
 * All zones of the front page. Only the top differs between layouts.
 *
 * @package Pressylo_Daily
 * @version 1.0.0
 *
 * @var array<string, mixed> $args {
 *     @type string               $layout Name of the layout.
 *     @type string|null          $top    Which file shows the top. Null for the usual one.
 *     @type array<string, array> $zones  Each with "label", "url", "look" and "articles".
 * }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pressylo_daily_zones = $args['zones'];
$pressylo_daily_count = 0;
$pressylo_daily_ads   = array(
	1 => 'front_1',
	4 => 'front_2',
	9 => 'front_3',
);

if ( isset( $pressylo_daily_zones['topics_line'] ) ) {
	get_template_part( 'template-parts/front/topics-line' );
}
printf( '<div class="pressylo-daily-zones pressylo-daily-zones--%s">', esc_attr( $args['layout'] ) );
get_template_part( 'template-parts/front/top', $args['top'], $pressylo_daily_zones );
foreach ( pressylo_daily_group_zones( array_diff_key( $pressylo_daily_zones, array_flip( array( 'topics_line', 'lead_story', 'top_stories', 'latest' ) ) ) ) as $pressylo_daily_block ) {
	get_template_part( 'template-parts/front/' . $pressylo_daily_block['part'], null, $pressylo_daily_block );
	++$pressylo_daily_count;
	if ( isset( $pressylo_daily_ads[ $pressylo_daily_count ] ) ) {
		pressylo_daily_show_ad( $pressylo_daily_ads[ $pressylo_daily_count ] );
	}
}
echo '</div>';
