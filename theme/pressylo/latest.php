<?php
/**
 * The newest articles, all or of one kind.
 *
 * @package Pressylo_Daily
 * @version 0.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pressylo_daily_page  = pressylo_daily_ask_plugin( 'page' );
$pressylo_daily_links = array_map(
	static fn( array $format ): array => array(
		'name'       => $format['label'],
		'url'        => $format['url'],
		'is_current' => $format['key'] === $pressylo_daily_page['format'],
	),
	$pressylo_daily_page['formats']
);

get_header();
get_template_part(
	'template-parts/site/page-head',
	null,
	array(
		'title' => esc_html( $pressylo_daily_page['title'] ),
		'links' => $pressylo_daily_links,
	)
);
get_template_part( 'template-parts/site/list', null, array( 'has_section' => true ) );
get_footer();
