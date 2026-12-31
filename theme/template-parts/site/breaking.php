<?php
/**
 * What is breaking now. Readers can close it, and a script takes away what has
 * ended while the page stood in a cache.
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
?>
<section class="pressylo-daily-breaking" aria-label="<?php esc_attr_e( 'Breaking news', 'pressylo-daily' ); ?>" data-breaking="<?php echo esc_attr( implode( '-', array_column( $pressylo_daily_items, 'id' ) ) ); ?>">
	<div class="pressylo-daily-wide">
		<strong><?php esc_html_e( 'Breaking', 'pressylo-daily' ); ?></strong>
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
		<button type="button" class="pressylo-daily-needs-script" data-close-breaking>
			<?php pressylo_daily_show_icon( 'close' ); ?>
			<span class="screen-reader-text"><?php esc_html_e( 'Close breaking news', 'pressylo-daily' ); ?></span>
		</button>
	</div>
</section>
