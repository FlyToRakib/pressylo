<?php
/**
 * Adds all articles of the sample newspaper at once. The product does it with
 * a job, in portions. Run with "wp eval-file".
 *
 * @package Pressylo
 */

use Pressylo\Core\Plugin;
use Pressylo\Modules\FrontPage\SampleNewspaper;

$pressylo_sample = Plugin::get_container()->get( SampleNewspaper::class );
$pressylo_count  = $pressylo_sample->count_articles();
for ( $pressylo_number = 0; $pressylo_number < $pressylo_count; $pressylo_number++ ) {
	$pressylo_sample->add_article( $pressylo_number );
}
$pressylo_sample->set_state( 'ready' );
