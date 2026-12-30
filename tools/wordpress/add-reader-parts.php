<?php
/**
 * A poll, a news tip and a push message for the tests of screens and pages.
 *
 * @package Pressylo
 */

use Pressylo\Core\Plugin;
use Pressylo\Modules\NewsTips\NewsTips;
use Pressylo\Modules\Polls\PollRepository;
use Pressylo\Modules\Polls\Polls;
use Pressylo\Modules\WebPush\PushMessageRepository;

$get  = static fn( string $name ): object => Plugin::get_container()->get( $name );
$poll = $get( Polls::class )->save(
	0,
	array(
		'question' => 'Should the city close its old market for cars?',
		'answers'  => array( 'Yes, the whole day', 'Only at the weekend', 'No' ),
		'ends_at'  => null,
	),
	1
);
$get( PollRepository::class )->update(
	$poll['id'],
	array(
		'status'       => 'published',
		'published_at' => gmdate( 'Y-m-d H:i:s' ),
	),
	$poll['version']
);
foreach ( array( 0, 0, 0, 1, 2 ) as $number => $option ) {
	$get( PollRepository::class )->vote( $poll['id'], $poll['options'][ $option ]['id'], md5( (string) $number ) );
}
$get( NewsTips::class )->add(
	'The new bridge has cracks',
	"I work on the bridge. Since last week there are cracks below the third arch.\n\nNobody has told the city. I have pictures.",
	'Ask at the tea stall beside the ferry for Rana.',
	array(
		array(
			'name'  => 'cracks.txt',
			'bytes' => 'Third arch, left side.',
		),
	)
);
foreach ( array(
	array( 'breaking', 'River villages get their first all-weather bridge after thirty years of waiting', 1840, 412 ),
	array( 'everyone', 'Our new front page is here. Tell us what you think.', 5210, 640 ),
) as list( $audience, $text, $sent, $clicks ) ) {
	$get( PushMessageRepository::class )->insert(
		array(
			'article_id'  => null,
			'title'       => 'breaking' === $audience ? 'Breaking news' : 'Test newspaper',
			'body'        => $text,
			'target_url'  => home_url( '/' ),
			'audience'    => $audience,
			'status'      => 'sent',
			'finished_at' => gmdate( 'Y-m-d H:i:s' ),
			'sent_count'  => $sent,
			'click_count' => $clicks,
		),
		1
	);
}
echo "OK a poll, a tip and two push messages\n";
