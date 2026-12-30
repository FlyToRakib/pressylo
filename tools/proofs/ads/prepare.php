<?php
/**
 * Two campaigns for one place. One has three times the weight of the other.
 * Used by "wp eval-file".
 *
 * @package Pressylo
 */

use Pressylo\Core\Plugin;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Actions\ActionRunner;
use Pressylo\Platform\Access\Surface;
use Pressylo\Platform\Settings\SettingsRepository;

// Signed in like a person, because some actions are only for people.
$token                          = WP_Session_Tokens::get_instance( 1 )->create( time() + HOUR_IN_SECONDS );
$_COOKIE[ LOGGED_IN_COOKIE ]    = wp_generate_auth_cookie( 1, time() + HOUR_IN_SECONDS, 'logged_in', $token );
$GLOBALS['wp_rest_auth_cookie'] = true;
wp_set_current_user( 1 );
// This site is thrown away. Its owner has no phone for a second step.
Plugin::get_container()->get( SettingsRepository::class )->update( 'security', array( 'second_step_for' => 'nobody' ) );
$run = static fn( string $name, array $input ): array => Plugin::get_container()->get( ActionRunner::class )->run( $name, $input, Actor::from_request( Surface::Newsroom ) );

$run(
	'platform.update_settings',
	array(
		'section' => 'analytics',
		'values'  => array( 'is_counting' => true ),
	)
);
$made = array();
foreach ( array( 'heavy' => 30, 'light' => 10 ) as $name => $weight ) {
	$campaign = $run(
		'advertising.create_campaign',
		array(
			'name'          => $name,
			'priority_tier' => 'house',
			'weight'        => $weight,
			'slot_keys'     => array( 'header_top' ),
		)
	);
	$creative = $run(
		'advertising.submit_creative',
		array(
			'campaign_id'   => $campaign['id'],
			'creative_type' => 'text',
			'headline'      => $name,
			'target_url'    => 'https://example.com/',
		)
	);
	$run(
		'advertising.approve_creative',
		array(
			'creative_id' => $creative['id'],
			'version'     => $creative['version'],
		)
	);
	$started       = $run(
		'advertising.start_campaign',
		array(
			'campaign_id' => $campaign['id'],
			'version'     => $run( 'advertising.get_campaign', array( 'campaign_id' => $campaign['id'] ) )['version'],
		)
	);
	$made[ $name ] = array(
		'campaign_id' => $campaign['id'],
		'version'     => $started['version'],
	);
}
echo wp_json_encode( $made );
