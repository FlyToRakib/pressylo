<?php
/**
 * A row to swipe. It never moves by itself.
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

$pressylo_daily_name = wp_unique_id( 'pressylo-daily-row-' );
?>
<section class="pressylo-daily-block pressylo-daily-dark">
	<div class="pressylo-daily-wide">
		<div class="pressylo-daily-block__head">
			<h2>
				<?php if ( '' === $args['url'] ) : ?>
					<?php echo esc_html( $args['label'] ); ?>
				<?php else : ?>
					<a href="<?php echo esc_url( $args['url'] ); ?>"><?php echo esc_html( $args['label'] ); ?></a>
				<?php endif; ?>
			</h2>
			<div class="pressylo-daily-arrows pressylo-daily-needs-script">
				<button type="button" data-swipe="-1" aria-controls="<?php echo esc_attr( $pressylo_daily_name ); ?>">
					<?php pressylo_daily_show_icon( 'back' ); ?>
					<span class="screen-reader-text"><?php esc_html_e( 'Back', 'pressylo-daily' ); ?></span>
				</button>
				<button type="button" data-swipe="1" aria-controls="<?php echo esc_attr( $pressylo_daily_name ); ?>">
					<?php pressylo_daily_show_icon( 'next' ); ?>
					<span class="screen-reader-text"><?php esc_html_e( 'Next', 'pressylo-daily' ); ?></span>
				</button>
			</div>
		</div>
		<div class="pressylo-daily-swipe" id="<?php echo esc_attr( $pressylo_daily_name ); ?>" role="group" tabindex="0" aria-label="<?php echo esc_attr( $args['label'] ); ?>">
			<?php
			foreach ( $args['articles'] as $pressylo_daily_id ) {
				pressylo_daily_show_card( $pressylo_daily_id, 'standard', array( 'has_section' => true ) );
			}
			?>
		</div>
	</div>
</section>
