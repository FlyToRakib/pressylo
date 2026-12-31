<?php
/**
 * Opinions with the faces of their authors.
 *
 * @package Pressylo_Daily
 * @version 1.0.0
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
	<?php pressylo_daily_show_block_head( $args['label'], $args['url'] ); ?>
	<div class="pressylo-daily-grid">
		<?php
		foreach ( $args['articles'] as $pressylo_daily_id ) {
			pressylo_daily_show_card( $pressylo_daily_id, 'opinion' );
		}
		?>
	</div>
</section>
