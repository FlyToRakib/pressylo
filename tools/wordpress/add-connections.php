<?php
/**
 * A key, a webhook and sources for the tests of screens.
 *
 * @package Pressylo
 */

use Pressylo\Core\Plugin;
use Pressylo\Modules\Api\ApiKeys;
use Pressylo\Modules\Api\Webhooks;
use Pressylo\Modules\Api\WebhookDeliveryRepository;
use Pressylo\Modules\ContentImport\ImportedItems;
use Pressylo\Modules\ContentImport\ImportSources;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\Surface;

$get   = static fn( string $name ): object => Plugin::get_container()->get( $name );
$owner = get_user_by( 'login', 'anna' );
wp_set_current_user( $owner->ID );
$actor = Actor::for_user( $owner->ID, Surface::Newsroom );
$get( ApiKeys::class )->create(
	array(
		'name'        => 'Print system',
		'permissions' => array( 'edit_others_articles' ),
	),
	$actor
);
list( $hook ) = $get( Webhooks::class )->save(
	null,
	array(
		'name'   => 'Zapier: new article into our group',
		'url'    => 'https://example.com/hooks/catch/123',
		'events' => array( 'article_published' ),
		'status' => 'active',
	),
	0,
	$owner->ID
);
$get( Webhooks::class )->on_event( 'article_published', array( 'article_id' => 1 ) );
foreach ( array(
	array( 'app', 'Our writing app', '', 'own' ),
	array( 'feed', 'River News Agency', 'https://example.com/feed.xml', 'licensed' ),
	array( 'api', 'Sports data', 'https://example.com/api/news', 'facts_only' ),
	array( 'file', 'Old website', '', 'own' ),
) as list( $type, $name, $url, $rights ) ) {
	$source = $get( ImportSources::class )->create( $type, compact( 'name', 'url', 'rights' ) + array( 'status' => 'paused' ), 0, $actor );
	foreach ( 'app' === $type ? array( 'Ferry timetable changes in January', 'School wins prize for its garden' ) : array() as $number => $headline ) {
		$get( ImportedItems::class )->receive(
			$source,
			array(
				'external_id'  => "sample-{$number}",
				'headline'     => $headline,
				'body'         => 'A short text.',
				'original_url' => "https://example.com/{$number}",
			),
			$owner->ID
		);
	}
}
echo "OK a key, a webhook and four sources\n";
