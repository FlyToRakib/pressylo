<?php
/**
 * Switches the counting on and adds visits of a week, so that reports have
 * something to show. Run with "wp eval-file".
 *
 * @package Pressylo
 */

use Pressylo\Core\Plugin;
use Pressylo\Modules\Analytics\VisitCounter;
use Pressylo\Modules\Articles\ArticleSync;
use Pressylo\Platform\Settings\SettingsRepository;

$pressylo_services = Plugin::get_container();
$pressylo_services->get( SettingsRepository::class )->update( 'analytics', array( 'is_counting' => true ) );
// The article of a new WordPress gets its record from a job that has not run yet.
$pressylo_services->get( ArticleSync::class )->sync( get_post( 1 ) );
$pressylo_sources = array( 'www.google.com', 'www.facebook.com', 'news.google.com', '' );
$pressylo_visits  = array();
for ( $pressylo_day = 0; $pressylo_day < 7; $pressylo_day++ ) {
	for ( $pressylo_visit = 0; $pressylo_visit < 40 + 15 * ( $pressylo_day % 3 ); $pressylo_visit++ ) {
		$pressylo_visits[] = array(
			'received_at'      => gmdate( 'Y-m-d H:i:s', time() - $pressylo_day * DAY_IN_SECONDS ),
			'visitor_day_hash' => md5( "{$pressylo_day}:{$pressylo_visit}" ),
			'payload'          => array(
				'view' => array(
					'article'   => $pressylo_visit % 3 ? 1 : 0,
					'first'     => true,
					'is_inside' => false,
					'seconds'   => 20 + $pressylo_visit,
					'depth'     => 60,
					'device'    => $pressylo_visit % 4 ? 'phone' : 'desktop',
					'host'      => $pressylo_sources[ $pressylo_visit % 4 ],
					'medium'    => '',
					'term'      => 0 === $pressylo_visit % 10 ? 'election' : '',
				),
			),
		);
	}
}
$pressylo_services->get( VisitCounter::class )->count( $pressylo_visits );
