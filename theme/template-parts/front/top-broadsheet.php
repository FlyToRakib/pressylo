<?php
/**
 * Stories on the left, the lead in the middle, the newest on the right.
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
<div class="pressylo-daily-wide pressylo-daily-top pressylo-daily-top--broadsheet">
	<div class="pressylo-daily-top__lead">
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
		<div class="pressylo-daily-pair">
			<?php
			foreach ( array_slice( $args['top_stories']['articles'] ?? array(), 0, 2 ) as $pressylo_daily_id ) {
				pressylo_daily_show_card( $pressylo_daily_id, 'standard', array( 'level' => 'h2' ) );
			}
			?>
		</div>
	</div>
	<?php if ( count( $args['top_stories']['articles'] ?? array() ) > 2 ) : ?>
		<section class="pressylo-daily-ruled pressylo-daily-top__side" aria-label="<?php echo esc_attr( $args['top_stories']['label'] ); ?>">
			<?php
			foreach ( array_slice( $args['top_stories']['articles'], 2 ) as $pressylo_daily_number => $pressylo_daily_id ) {
				pressylo_daily_show_card(
					$pressylo_daily_id,
					0 === $pressylo_daily_number ? 'standard' : 'headline',
					array(
						'has_section' => true,
						'has_intro'   => true,
						'level'       => 'h2',
					)
				);
			}
			?>
		</section>
	<?php endif; ?>
	<?php get_template_part( 'template-parts/front/latest', null, $args ); ?>
</div>
