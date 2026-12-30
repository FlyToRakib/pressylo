<?php
/**
 * Adds two newsletters, an issue and some readers to a test site.
 * Used by "wp eval-file".
 *
 * @package Pressylo
 */

use Pressylo\Core\Plugin;
use Pressylo\Modules\Newsletters\NewsletterIssues;
use Pressylo\Modules\Newsletters\Newsletters;
use Pressylo\Modules\Newsletters\Subscribers;

$make    = static fn( string $name, string $description, bool $is_scheduled ): array => Plugin::get_container()->get( Newsletters::class )->save(
	null,
	array(
		'name'         => $name,
		'description'  => $description,
		'design'       => 'pictures',
		'is_scheduled' => $is_scheduled,
		'schedule'     => array(
			'days'    => 'every_day',
			'weekday' => 1,
			'time'    => '07:00',
		),
		'fill_rule'    => array(
			'source'      => 'newest',
			'section_ids' => array(),
			'count'       => 8,
		),
		'is_automatic' => false,
		'counts_opens' => true,
		'is_active'    => true,
	),
	0,
	1
);
$morning = $make( 'Morning news', 'What you need to know, every day at seven.', true );
$make( 'Weekend', 'Long stories for a quiet hour.', false );
$people = array();
foreach ( array( 'Anika Chowdhury', 'Tanvir Hasan', 'Mitu Das', 'Rahim Uddin' ) as $name ) {
	$people[] = array(
		'name'  => $name,
		'email' => strtolower( strtok( $name, ' ' ) ) . '@example.com',
	);
}
Plugin::get_container()->get( Subscribers::class )->import( $people, array( $morning['id'] ), 'Form on the old website, 2025' );
$rules = Plugin::get_container()->get( NewsletterIssues::class );
$rules->create( $rules->find_newsletter( $morning['id'] ), 'Good morning', "Good morning,\nhere is what happened while you slept.", null, 1 );
echo "OK two newsletters\n";
