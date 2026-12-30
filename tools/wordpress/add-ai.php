<?php
/**
 * Connects the pretended AI service and lets it work, for the tests of screens.
 *
 * @package Pressylo
 */

use Pressylo\Core\Plugin;
use Pressylo\Modules\Ai\ActionTools;
use Pressylo\Modules\Ai\AiAccount;
use Pressylo\Modules\Ai\AiProviders;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\Surface;
use Pressylo\Platform\Actions\ActionRunner;
use Pressylo\Platform\Jobs\JobRunner;
use Pressylo\Platform\Settings\SettingsRepository;

$get   = static fn( string $name ): object => Plugin::get_container()->get( $name );
$owner = get_user_by( 'login', 'anna' );
wp_set_current_user( $owner->ID );
$actor = Actor::for_user( $owner->ID, Surface::Newsroom );
$get( AiAccount::class )->save( $get( AiProviders::class )->get_all()['pretend'], array( 'key' => 'a-word' ), $owner->ID );
$get( SettingsRepository::class )->update(
	'ai',
	array(
		'searches_web' => true,
		'house_style'  => 'Short sentences. People first, then numbers.',
		'word_rules'   => array(
			array(
				'use'   => 'city council',
				'avoid' => 'municipality',
			),
		),
	)
);
$article = $get( ActionRunner::class )->run(
	'ai.write_article',
	array(
		'topic'    => 'New bridge over the river',
		'material' => 'The bridge opens on Friday. The work took three years.',
	),
	$actor
)['article_id'];
$get( JobRunner::class )->run_due( 60 );
$get( ActionTools::class )->use(
	'prepare_change',
	array(
		'action' => 'taxonomy.create_topic',
		'input'  => '{"name":"Ferry"}',
		'reason' => 'Two articles are about the ferry.',
	),
	$actor,
	'app',
	'My AI app'
);
$words = str_word_count( wp_strip_all_tags( get_post( $article )->post_content ) );
if ( $words < 50 ) {
	echo "FAILED the pretended AI wrote {$words} words\n";
	exit( 1 );
}
echo "OK the pretended AI wrote an article and prepared a change\n";
