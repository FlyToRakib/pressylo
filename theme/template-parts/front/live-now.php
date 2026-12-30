<?php
/**
 * What happens at this moment.
 *
 * @package Pressylo_Daily
 * @version 0.1.0
 *
 * @var array<string, mixed> $args The zone.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<section class="pressylo-daily-live" aria-label="<?php echo esc_attr( $args['label'] ); ?>">
	<ul class="pressylo-daily-wide pressylo-daily-plain-list">
		<?php foreach ( $args['articles'] as $pressylo_daily_id ) : ?>
			<?php $pressylo_daily_article = pressylo_daily_get_article( $pressylo_daily_id ); ?>
			<?php if ( $pressylo_daily_article ) : ?>
				<li>
					<span class="pressylo-daily-label pressylo-daily-label--live"><?php echo esc_html( $args['label'] ); ?></span>
					<h2><a href="<?php echo esc_url( $pressylo_daily_article['url'] ); ?>"><?php echo wp_kses_post( $pressylo_daily_article['front_headline'] ); ?></a></h2>
				</li>
			<?php endif; ?>
		<?php endforeach; ?>
	</ul>
</section>
