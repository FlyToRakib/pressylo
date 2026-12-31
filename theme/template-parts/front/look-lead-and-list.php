<?php
/**
 * One large story, beside it a list of headlines.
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
	<div class="pressylo-daily-lead-list">
		<?php pressylo_daily_show_card( $args['articles'][0], 'standard', array( 'has_intro' => true ) ); ?>
		<div class="pressylo-daily-ruled">
			<?php
			foreach ( array_slice( $args['articles'], 1 ) as $pressylo_daily_id ) {
				pressylo_daily_show_card( $pressylo_daily_id, 'headline' );
			}
			?>
		</div>
	</div>
</section>
