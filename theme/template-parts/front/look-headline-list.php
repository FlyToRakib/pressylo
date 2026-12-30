<?php
/**
 * Only headlines and times.
 *
 * @package Pressylo_Daily
 * @version 0.1.0
 *
 * @var array<string, mixed> $args {
 *     @type string $label    Name of the block.
 *     @type string $url      Where more of it is.
 *     @type int[]  $articles Articles in their order.
 * }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<section class="pressylo-daily-block pressylo-daily-wide">
	<?php
	pressylo_daily_show_block_head( $args['label'], $args['url'] );
	pressylo_daily_show_times( $args['articles'] );
	?>
</section>
