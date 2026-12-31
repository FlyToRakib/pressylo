<?php
/**
 * The lead with the newest beside it, below them four stories in a row.
 *
 * @package Pressylo_Daily
 * @version 1.0.0
 *
 * @var array<string, array<string, mixed>> $args Zones of the front page.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="pressylo-daily-wide pressylo-daily-top pressylo-daily-top--local">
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
	get_template_part( 'template-parts/front/latest', null, $args );
	?>
	<?php if ( ! empty( $args['top_stories']['articles'] ) ) : ?>
		<section class="pressylo-daily-grid" aria-label="<?php echo esc_attr( $args['top_stories']['label'] ); ?>">
			<?php
			foreach ( $args['top_stories']['articles'] as $pressylo_daily_id ) {
				pressylo_daily_show_card(
					$pressylo_daily_id,
					'standard',
					array(
						'has_section' => true,
						'level'       => 'h2',
					)
				);
			}
			?>
		</section>
	<?php endif; ?>
</div>
