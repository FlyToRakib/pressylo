<?php
/**
 * What is breaking now. Several headlines slide or scroll, as the editors want
 * it. Readers can stop and close them, and a script takes away what has ended
 * while the page stood in a cache.
 *
 * @package Pressylo_Daily
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pressylo_daily_items = pressylo_daily_ask_plugin( 'breaking_items' );
if ( ! $pressylo_daily_items ) {
	return;
}
$pressylo_daily_look = pressylo_daily_ask_plugin( 'breaking_look' ) + array(
	'motion'  => 'slide',
	'seconds' => 5,
	'speed'   => 'normal',
	'has_dot' => true,
);

$pressylo_daily_moves = 'still' !== $pressylo_daily_look['motion'] && count( $pressylo_daily_items ) > 1;
// A single headline has nothing to scroll with, and may need two lines.
$pressylo_daily_motion = $pressylo_daily_moves ? $pressylo_daily_look['motion'] : 'still';
?>
<section class="pressylo-daily-breaking" data-motion="<?php echo esc_attr( $pressylo_daily_motion ); ?>" data-seconds="<?php echo (int) $pressylo_daily_look['seconds']; ?>" data-speed="<?php echo esc_attr( $pressylo_daily_look['speed'] ); ?>" aria-label="<?php esc_attr_e( 'Breaking news', 'pressylo-daily' ); ?>" data-breaking="<?php echo esc_attr( implode( '-', array_column( $pressylo_daily_items, 'id' ) ) ); ?>">
	<div class="pressylo-daily-wide">
		<strong>
			<?php if ( $pressylo_daily_look['has_dot'] ) : ?>
				<span class="pressylo-daily-breaking__dot" aria-hidden="true"></span>
			<?php endif; ?>
			<?php esc_html_e( 'Breaking:', 'pressylo-daily' ); ?>
		</strong>
		<div class="pressylo-daily-breaking__window">
			<ul class="pressylo-daily-plain-list">
				<?php foreach ( $pressylo_daily_items as $pressylo_daily_item ) : ?>
					<li data-ends="<?php echo esc_attr( $pressylo_daily_item['ends_at'] ); ?>">
						<?php if ( '' === $pressylo_daily_item['url'] ) : ?>
							<?php echo esc_html( $pressylo_daily_item['text'] ); ?>
						<?php else : ?>
							<a href="<?php echo esc_url( $pressylo_daily_item['url'] ); ?>"><?php echo esc_html( $pressylo_daily_item['text'] ); ?></a>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
		<?php if ( $pressylo_daily_moves ) : ?>
			<div class="pressylo-daily-breaking__tools pressylo-daily-needs-script">
				<button type="button" data-headline="-1">
					<?php pressylo_daily_show_icon( 'back' ); ?>
					<span class="screen-reader-text"><?php esc_html_e( 'Previous headline', 'pressylo-daily' ); ?></span>
				</button>
				<button type="button" data-pause-headlines aria-pressed="false">
					<?php
					pressylo_daily_show_icon( 'pause' );
					pressylo_daily_show_icon( 'play' );
					?>
					<span class="screen-reader-text"><?php esc_html_e( 'Pause headlines', 'pressylo-daily' ); ?></span>
				</button>
				<button type="button" data-headline="1">
					<?php pressylo_daily_show_icon( 'next' ); ?>
					<span class="screen-reader-text"><?php esc_html_e( 'Next headline', 'pressylo-daily' ); ?></span>
				</button>
			</div>
		<?php endif; ?>
		<button type="button" class="pressylo-daily-needs-script" data-close-breaking>
			<?php pressylo_daily_show_icon( 'close' ); ?>
			<span class="screen-reader-text"><?php esc_html_e( 'Close breaking news', 'pressylo-daily' ); ?></span>
		</button>
	</div>
</section>
