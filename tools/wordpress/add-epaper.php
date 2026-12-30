<?php
/**
 * Adds two editions of the e-paper with drawn pages, for the tests of screens.
 *
 * @package Pressylo
 */

use Pressylo\Core\Plugin;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\Surface;
use Pressylo\Platform\Actions\ActionRunner;

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/media.php';

$person = get_user_by( 'login', 'anna' ) ? get_user_by( 'login', 'anna' )->ID : 1;
wp_set_current_user( $person );
$actor  = Actor::for_user( $person, Surface::Newsroom );
$runner = Plugin::get_container()->get( ActionRunner::class );
$images = array();
foreach ( range( 1, 4 ) as $number ) {
	$image = imagecreatetruecolor( 900, 1300 );
	$paper = imagecolorallocate( $image, 252, 250, 244 );
	$ink   = imagecolorallocate( $image, 40, 40, 44 );
	$grey  = imagecolorallocate( $image, 176, 174, 168 );
	$photo = imagecolorallocate( $image, 70 + 30 * $number, 110, 140 );
	imagefilledrectangle( $image, 0, 0, 900, 1300, $paper );
	imagefilledrectangle( $image, 60, 60, 840, 130, $ink );
	imagefilledrectangle( $image, 60, 170, 620, 210, $ink );
	imagefilledrectangle( $image, 60, 240, 570, 560, $photo );
	for ( $line = 0; $line < 44; $line++ ) {
		foreach ( array( 60, 325, 590 ) as $column => $left ) {
			$top = 240 + 23 * $line;
			if ( $column > 1 || $top > 580 ) {
				imagefilledrectangle( $image, $left, $top, $left + ( $line % 9 ? 245 : 150 ), $top + 7, $grey );
			}
		}
	}
	$file = wp_tempnam( "page-{$number}.png" );
	imagepng( $image, $file );
	$images[] = media_handle_sideload(
		array(
			'name'     => "newspaper-{$number}.png",
			'tmp_name' => $file,
		),
		0,
		"Newspaper page {$number}"
	);
}
foreach ( array( '-1 day', '-2 days' ) as $moment ) {
	$edition = $runner->run(
		'epaper.create_epaper_edition',
		array(
			'edition_on' => (string) wp_date( 'Y-m-d', strtotime( $moment ) ),
			'pages'      => array_map( static fn( int $id ): array => array( 'image_id' => $id ), $images ),
		),
		$actor
	);
	$runner->run(
		'epaper.publish_epaper_edition',
		array(
			'edition_id' => $edition['id'],
			'version'    => $edition['version'],
		),
		$actor
	);
}
echo "OK two editions of the e-paper\n";
