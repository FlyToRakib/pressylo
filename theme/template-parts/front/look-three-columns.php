<?php
/**
 * Up to three sections side by side.
 *
 * @package Pressylo_Daily
 * @version 1.0.0
 *
 * @var array<string, mixed> $args {
 *     @type array[] $columns Zones, each with "label", "url" and "articles".
 * }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="pressylo-daily-block pressylo-daily-wide pressylo-daily-columns">
	<?php foreach ( $args['columns'] as $pressylo_daily_zone ) : ?>
		<section>
			<?php pressylo_daily_show_block_head( $pressylo_daily_zone['label'], $pressylo_daily_zone['url'] ); ?>
			<div class="pressylo-daily-ruled">
				<?php
				foreach ( $pressylo_daily_zone['articles'] as $pressylo_daily_number => $pressylo_daily_id ) {
					pressylo_daily_show_card( $pressylo_daily_id, 0 === $pressylo_daily_number ? 'standard' : 'headline' );
				}
				?>
			</div>
		</section>
	<?php endforeach; ?>
</div>
