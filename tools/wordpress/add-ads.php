<?php
/**
 * Fills all places for ads of a test site with own ads, one picture for each
 * size. Used by "wp eval-file".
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
$run = static fn( string $name, array $input = array() ): array => Plugin::get_container()->get( ActionRunner::class )->run( "advertising.{$name}", $input, Actor::from_request( Surface::Newsroom ) );

/** A picture that says how large it is. */
$draw = static function ( string $size ): int {
	list( $width, $height ) = array_map( intval( ... ), explode( 'x', $size ) );
	$image = imagecreatetruecolor( $width, $height );
	imagefill( $image, 0, 0, imagecolorallocate( $image, 22, 78, 99 ) );
	imagestring( $image, 5, intdiv( $width - 9 * strlen( $size ), 2 ), intdiv( $height, 2 ) - 8, $size, imagecolorallocate( $image, 255, 255, 255 ) );
	$file = wp_upload_dir()['path'] . "/ad-{$size}.png";
	imagepng( $image, $file );
	return (int) wp_insert_attachment(
		array(
			'post_mime_type' => 'image/png',
			'post_title'     => "Ad {$size}",
			'post_status'    => 'inherit',
		),
		$file
	);
};

$slots = $run( 'list_ad_slots' )['slots'];
foreach ( $slots as $slot ) {
	if ( ! $slot['is_active'] && 'theme' === $slot['origin'] ) {
		$run(
			'update_ad_slot',
			array(
				'slot_key'  => $slot['key'],
				'version'   => $slot['version'],
				'is_active' => true,
			)
		);
	}
}
$campaign = $run(
	'create_campaign',
	array(
		'name'          => 'Our own ads',
		'priority_tier' => 'house',
		'slot_keys'     => array_column( $slots, 'key' ),
	)
);
$sizes    = array_unique( array_merge( ...array_map( static fn( array $slot ): array => array_merge( ...array_values( $slot['sizes'] ) ), $slots ) ) );
foreach ( $sizes as $size ) {
	$media = $draw( $size );
	wp_update_attachment_metadata( $media, array_combine( array( 'width', 'height' ), array_map( intval( ... ), explode( 'x', $size ) ) ) + array( 'file' => _wp_relative_upload_path( get_attached_file( $media ) ) ) );
	$creative = $run(
		'submit_creative',
		array(
			'campaign_id'   => $campaign['id'],
			'creative_type' => 'image',
			'size'          => $size,
			'media_id'      => $media,
			'alt_text'      => "Our own ad {$size}",
			'target_url'    => 'https://example.com/subscribe',
		)
	);
	$run(
		'approve_creative',
		array(
			'creative_id' => $creative['id'],
			'version'     => $creative['version'],
		)
	);
}
$run( 'start_campaign', array_intersect_key( $run( 'get_campaign', array( 'campaign_id' => $campaign['id'] ) ), array( 'version' => 0 ) ) + array( 'campaign_id' => $campaign['id'] ) );
echo 'OK ads in ' . count( $slots ) . " places\n";
