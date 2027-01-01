<?php
/**
 * What happens at this moment.
 *
 * @package Pressylo_Daily
 * @version 1.0.0
 *
 * @var array<string, mixed> $args The zone.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// One story has room for its three newest entries, several stories for one each.
$pressylo_daily_most = 1 === count( $args['articles'] ) ? 3 : 1;
?>
<section class="pressylo-daily-live" aria-label="<?php echo esc_attr( $args['label'] ); ?>">
	<ul class="pressylo-daily-wide pressylo-daily-plain-list">
		<?php foreach ( $args['articles'] as $pressylo_daily_id ) : ?>
			<?php $pressylo_daily_article = pressylo_daily_get_article( $pressylo_daily_id ); ?>
			<?php if ( $pressylo_daily_article ) : ?>
				<li>
					<span class="pressylo-daily-label pressylo-daily-label--live"><?php echo esc_html( $args['label'] ); ?></span>
					<h2><a href="<?php echo esc_url( $pressylo_daily_article['url'] ); ?>"><?php echo wp_kses_post( $pressylo_daily_article['front_headline'] ); ?></a></h2>
					<?php $pressylo_daily_updates = pressylo_daily_ask_plugin( 'live_updates', $pressylo_daily_id, $pressylo_daily_most )['updates'] ?? array(); ?>
					<?php if ( $pressylo_daily_updates ) : ?>
						<ul class="pressylo-daily-plain-list">
							<?php foreach ( $pressylo_daily_updates as $pressylo_daily_update ) : ?>
								<li>
									<?php pressylo_daily_show_time( $pressylo_daily_update['published_at'], 'clock' ); ?>
									<a href="<?php echo esc_url( "{$pressylo_daily_article['url']}#update-{$pressylo_daily_update['id']}" ); ?>"><?php echo esc_html( '' === $pressylo_daily_update['headline'] ? wp_trim_words( $pressylo_daily_update['body_html'], 12 ) : $pressylo_daily_update['headline'] ); ?></a>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</li>
			<?php endif; ?>
		<?php endforeach; ?>
	</ul>
</section>
