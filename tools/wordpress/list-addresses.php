<?php
/**
 * Addresses of the kinds of pages on a test site with the sample newspaper.
 * Used by "wp eval-file".
 *
 * @package Pressylo
 */

$find = static function ( string $format ): string {
	$ids = get_posts(
		array(
			'fields'      => 'ids',
			'numberposts' => 60,
			'orderby'     => 'ID',
			'order'       => 'ASC',
		)
	);
	foreach ( $ids as $id ) {
		$article = function_exists( 'pressylo_get_article' ) ? pressylo_get_article( $id ) : array( 'format' => 'standard' );
		if ( $format === ( $article['format'] ?? '' ) && has_post_thumbnail( $id ) ) {
			return (string) get_permalink( $id );
		}
	}
	return '';
};
$terms = static fn( string $taxonomy ): array => get_terms(
	array(
		'taxonomy' => $taxonomy,
		'orderby'  => 'count',
		'order'    => 'DESC',
		'parent'   => 0,
	)
);
$byline = function_exists( 'pressylo_get_byline' ) ? pressylo_get_byline( (int) url_to_postid( $find( 'standard' ) ) ) : array();
$pages  = array(
	'front'       => home_url( '/' ),
	'section'     => get_category_link( $terms( 'category' )[0] ),
	'topic'       => get_term_link( $terms( 'post_tag' )[0] ),
	'article'     => $find( 'standard' ),
	'opinion'     => $find( 'opinion' ),
	'gallery'     => $find( 'gallery' ),
	'review'      => $find( 'review' ),
	'fact_check'  => $find( 'fact_check' ),
	'live'        => $find( 'live_blog' ),
	'author'      => $byline[0]['url'] ?? get_author_posts_url( 1 ),
	'search'      => home_url( '/?s=bridge' ),
	'nothing'     => home_url( '/?s=zzzqqq' ),
	'day'         => get_month_link( (int) wp_date( 'Y' ), (int) wp_date( 'm' ) ),
	'page'        => (string) get_permalink( get_page_by_path( 'sample-page' ) ),
	'blocks'      => get_page_by_path( 'news-blocks' ) ? (string) get_permalink( get_page_by_path( 'news-blocks' ) ) : '',
	'missing'     => home_url( '/this-does-not-exist-at-all/' ),
	'latest'      => function_exists( 'pressylo_get_page_url' ) ? pressylo_get_page_url( 'latest' ) : '',
	'coverage'    => function_exists( 'pressylo_get_coverage' ) ? pressylo_get_coverage()[0]['url'] ?? '' : '',
	'coverages'   => function_exists( 'pressylo_get_page_url' ) ? pressylo_get_page_url( 'coverage' ) : '',
	'epaper'      => function_exists( 'pressylo_get_epaper_editions' ) ? pressylo_get_epaper_editions()[0]['url'] ?? '' : '',
	'epapers'     => function_exists( 'pressylo_get_page_url' ) ? pressylo_get_page_url( 'epaper' ) : '',
	'classifieds' => function_exists( 'pressylo_get_page_url' ) ? pressylo_get_page_url( 'classifieds' ) : '',
	'classified'  => function_exists( 'pressylo_get_page_url' ) && pressylo_get_page_url( 'classifieds' ) ? pressylo_get_page_url( 'classifieds', '1' ) : '',
	'place'       => function_exists( 'pressylo_get_page_url' ) && pressylo_get_page_url( 'classifieds' ) ? pressylo_get_page_url( 'classifieds', 'new' ) : '',
	'corrections' => function_exists( 'pressylo_get_page_url' ) ? pressylo_get_page_url( 'corrections' ) : '',
	'account'     => function_exists( 'pressylo_get_page_url' ) ? pressylo_get_page_url( 'account' ) : '',
	'newsletters' => function_exists( 'pressylo_get_page_url' ) ? pressylo_get_page_url( 'newsletters' ) : '',
	'tips'        => function_exists( 'pressylo_get_page_url' ) ? pressylo_get_page_url( 'tips' ) : '',
);
// Only some of them, e.g. "front,section".
$wanted = getenv( 'PRESSYLO_PAGES' );
if ( $wanted ) {
	$pages = array_intersect_key( $pages, array_flip( explode( ',', $wanted ) ) );
}
echo wp_json_encode( array_filter( $pages ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
