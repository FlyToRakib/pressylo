<?php
/**
 * The lead, the stories beside it and the newest.
 *
 * @package Pressylo_Daily
 * @version 0.1.0
 *
 * @var array<string, array<string, mixed>> $args Zones of the front page.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="pressylo-daily-wide pressylo-daily-top">
	<?php
	pressylo_daily_show_card(
		$args['lead_story']['articles'][0],
		'lead',
		array(
			'has_intro'   => true,
			'has_section' => true,
			'is_first'    => true,
			'level'       => 'h2',
		)
	);
	?>
	<?php if ( ! empty( $args['top_stories']['articles'] ) ) : ?>
		<section class="pressylo-daily-ruled" aria-label="<?php echo esc_attr( $args['top_stories']['label'] ); ?>">
			<?php
			foreach ( $args['top_stories']['articles'] as $pressylo_daily_number => $pressylo_daily_id ) {
				pressylo_daily_show_card(
					$pressylo_daily_id,
					'compact',
					array(
						'has_section' => true,
						'has_intro'   => 0 === $pressylo_daily_number,
						'level'       => 'h2',
					)
				);
			}
			?>
		</section>
	<?php endif; ?>
	<?php if ( ! empty( $args['latest']['articles'] ) ) : ?>
		<section class="pressylo-daily-latest">
			<h2><?php echo esc_html( $args['latest']['label'] ); ?></h2>
			<?php pressylo_daily_show_times( $args['latest']['articles'] ); ?>
			<?php pressylo_daily_show_ad( 'front_side' ); ?>
		</section>
	<?php endif; ?>
</div>
