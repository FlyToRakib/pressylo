<?php
/**
 * Fills the site of the load test and prints what readers open: articles,
 * front page, the file of a live blog and the address for visits.
 * Used by "wp eval-file".
 *
 * @package Pressylo
 */

use Pressylo\Core\Plugin;
use Pressylo\Modules\Analytics\VisitCounting;
use Pressylo\Modules\Articles\SiteAddresses;
use Pressylo\Modules\LiveBlogs\LiveBlogRepository;
use Pressylo\Modules\LiveBlogs\LiveBlogs;
use Pressylo\Modules\LiveBlogs\LiveFile;
use Pressylo\Platform\Settings\SettingsRepository;

$services = Plugin::get_container();
$services->get( SiteAddresses::class )->choose_for_new_site();
flush_rewrite_rules();
$services->get( SettingsRepository::class )->update( 'analytics', array( 'is_counting' => true ) );
$ids  = get_posts( 'fields=ids&numberposts=60' );
$live = '';
foreach ( $ids as $id ) {
	if ( 'live_blog' === pressylo_get_article( $id )['format'] ) {
		$services->get( LiveBlogs::class )->write_file( $id );
		$row  = $services->get( LiveBlogRepository::class )->find_for_article( $id );
		$live = $row ? $services->get( LiveFile::class )->get_url( $row['public_key'] ) : '';
		break;
	}
}
echo wp_json_encode(
	array(
		'front'    => home_url( '/' ),
		'articles' => array_map( get_permalink( ... ), $ids ),
		'ids'      => $ids,
		'live'     => $live,
		'visit'    => add_query_arg( VisitCounting::PARAMETER, '1', home_url( '/' ) ),
	),
	JSON_UNESCAPED_SLASHES
);
