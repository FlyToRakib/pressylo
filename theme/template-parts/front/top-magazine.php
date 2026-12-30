<?php
/**
 * The lead over the full width, below it three stories and the newest.
 *
 * @package Pressylo_Daily
 * @version 0.1.0
 *
 * @var array<string, array<string, mixed>> $args Zones of the front page.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_template_part( 'template-parts/front/look-wide-feature', null, array( 'is_first' => true ) + $args['lead_story'] );
?>
<div class="pressylo-daily-wide pressylo-daily-top pressylo-daily-top--magazine">
	<?php if ( ! empty( $args['top_stories']['articles'] ) ) : ?>
		<section class="pressylo-daily-grid" aria-label="<?php echo esc_attr( $args['top_stories']['label'] ); ?>">
			<?php
			foreach ( $args['top_stories']['articles'] as $pressylo_daily_id ) {
				pressylo_daily_show_card(
					$pressylo_daily_id,
					'standard',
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
