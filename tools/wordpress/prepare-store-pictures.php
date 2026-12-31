<?php
/**
 * Makes a busy day in the Newsroom for the pictures at WordPress.org: articles
 * in every stage, visits, and a person who signs in with the password in
 * PRESSYLO_TEST_PASSWORD. Run with "wp eval-file" after the sample newspaper.
 *
 * @package Pressylo
 */

use Pressylo\Core\Plugin;
use Pressylo\Modules\Analytics\VisitCounter;
use Pressylo\Modules\Articles\ArticleSync;
use Pressylo\Platform\Settings\SettingsRepository;

$pressylo_services = Plugin::get_container();
$pressylo_settings = $pressylo_services->get( SettingsRepository::class );
$pressylo_settings->update( 'security', array( 'second_step_for' => 'nobody' ) );
$pressylo_settings->update( 'analytics', array( 'is_counting' => true ) );
$pressylo_settings->update( 'workflow', array( 'start_workflow' => 'standard' ) );

$pressylo_person = wp_insert_user(
	array(
		'user_login'   => 'anna',
		'user_pass'    => (string) getenv( 'PRESSYLO_TEST_PASSWORD' ),
		'user_email'   => 'anna@example.com',
		'display_name' => 'Anna Rahman',
		'role'         => 'pressylo_owner',
	)
);

$pressylo_drafts = array(
	array( 'New ferry timetable starts on Monday', 'writing', 'national' ),
	array( 'What the budget means for small shops', 'writing', 'business' ),
	array( 'Portrait: the last clock maker of the old town', 'writing', 'culture' ),
	array( 'School meals get more vegetables', 'section_edit', 'national' ),
	array( 'City plans three new parks', 'section_edit', 'national' ),
	array( 'Women’s team reaches the final', 'copy_edit', 'sports' ),
	array( 'How to read an electricity bill', 'copy_edit', 'business' ),
	array( 'Clean water for twelve villages', 'fact_check', 'national' ),
	array( 'The night train returns after ten years', 'ready', 'national' ),
	array( 'Ten books for the long weekend', 'ready', 'culture' ),
);
foreach ( $pressylo_drafts as $pressylo_number => list( $pressylo_title, $pressylo_stage, $pressylo_section ) ) {
	$pressylo_term = get_term_by( 'slug', $pressylo_section, 'category' );
	$pressylo_id   = wp_insert_post(
		array(
			'post_title'    => $pressylo_title,
			'post_content'  => '<!-- wp:paragraph --><p>The first notes for this story.</p><!-- /wp:paragraph -->',
			'post_status'   => 'writing' === $pressylo_stage ? 'draft' : 'pending',
			'post_author'   => $pressylo_person,
			'post_category' => $pressylo_term ? array( $pressylo_term->term_id ) : array(),
		)
	);
	$pressylo_services->get( ArticleSync::class )->sync( get_post( $pressylo_id ) );
	// The way through all stages needs several people. For a picture, the place is enough.
	$GLOBALS['wpdb']->update( $GLOBALS['wpdb']->prefix . 'pressylo_article_details', array( 'stage' => $pressylo_stage ), array( 'id' => $pressylo_id ) );
}

$pressylo_articles = get_posts(
	array(
		'numberposts' => 12,
		'fields'      => 'ids',
	)
);
$pressylo_visits   = array();
for ( $pressylo_day = 0; $pressylo_day < 7; $pressylo_day++ ) {
	for ( $pressylo_visit = 0; $pressylo_visit < 400 + 60 * ( $pressylo_day % 3 ); $pressylo_visit++ ) {
		$pressylo_visits[] = array(
			'received_at'      => gmdate( 'Y-m-d H:i:s', time() - $pressylo_day * DAY_IN_SECONDS ),
			'visitor_day_hash' => md5( "{$pressylo_day}:{$pressylo_visit}" ),
			'payload'          => array(
				'view' => array(
					// The first articles have the most readers.
					'article'   => $pressylo_articles[ (int) floor( count( $pressylo_articles ) * ( ( $pressylo_visit % 97 ) / 97 ) ** 2 ) ],
					'first'     => true,
					'is_inside' => false,
					'seconds'   => 20 + $pressylo_visit % 200,
					'depth'     => 60,
					'device'    => $pressylo_visit % 4 ? 'phone' : 'desktop',
					'host'      => array( 'www.google.com', 'www.facebook.com', 'news.google.com', '' )[ $pressylo_visit % 4 ],
					'medium'    => '',
					'term'      => '',
				),
			),
		);
	}
}
$pressylo_services->get( VisitCounter::class )->count( $pressylo_visits );
echo (int) $pressylo_articles[1];
