<?php
/**
 * Draws each text of a list in one line, for the comparison with HarfBuzz:
 * php line.php <texts.json> <folder>.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

use Pressylo\Text\Drawing\TextPainter;
use Pressylo\Text\Font\FontSet;
use Pressylo\Text\Layout\Style;
use Pressylo\Text\Layout\Typesetter;

require __DIR__ . '/autoload.php';

$fonts = dirname( __DIR__, 3 ) . '/plugin/lib/text/fonts/';
foreach ( json_decode( (string) file_get_contents( $argv[1] ), true ) as $number => $item ) {
	$set = new FontSet();
	$set->add_family( 'sans', array( $fonts . $item['font'] ) );
	$typesetter = new Typesetter( $set );
	$lines      = $typesetter->lines( array( array( $item['text'], Style::make( array( 'size' => 100 ) ) ) ), 100000.0 );
	$image      = imagecreatetruecolor( (int) ceil( $lines[0]->width ) + 100, 300 );
	imagefill( $image, 0, 0, 0xFFFFFF );
	$lines[0]->baseline = 160.0;
	$lines              = array( $lines[0] );
	// The painter adds the baseline of the line to the top edge.
	( new TextPainter() )->paint_lines( $image, $lines, 50 - $lines[0]->pieces[0]->x, 0 );
	imagepng( $image, sprintf( '%s/%03d-ours.png', $argv[2], $number ) );
}
