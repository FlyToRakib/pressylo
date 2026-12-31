<?php
/**
 * All corrections, the newest first.
 *
 * @package Pressylo_Daily
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pressylo_daily_page = pressylo_daily_ask_plugin( 'page' );

get_header();
get_template_part(
	'template-parts/site/page-head',
	null,
	array(
		'title'       => esc_html( $pressylo_daily_page['title'] ),
		'description' => '<p>' . esc_html__( 'We make mistakes. When we find one, we correct it and say so here.', 'pressylo-daily' ) . '</p>',
	)
);
?>
<div class="pressylo-daily-wide pressylo-daily-block">
	<ol class="pressylo-daily-plain-list pressylo-daily-ruled pressylo-daily-corrections">
		<?php foreach ( $pressylo_daily_page['corrections'] as $pressylo_daily_correction ) : ?>
			<li>
				<p class="pressylo-daily-meta">
					<span class="pressylo-daily-label"><?php echo esc_html( $pressylo_daily_correction['label'] ); ?></span>
					<?php pressylo_daily_show_time( $pressylo_daily_correction['published_at'], 'full' ); ?>
				</p>
				<h2><a href="<?php echo esc_url( $pressylo_daily_correction['url'] ); ?>"><?php echo wp_kses_post( $pressylo_daily_correction['headline'] ); ?></a></h2>
				<?php echo wp_kses_post( $pressylo_daily_correction['body_html'] ); ?>
			</li>
		<?php endforeach; ?>
	</ol>
	<?php if ( ! $pressylo_daily_page['corrections'] ) : ?>
		<p><?php esc_html_e( 'There are no corrections.', 'pressylo-daily' ); ?></p>
	<?php endif; ?>
	<?php pressylo_daily_show_page_links( $pressylo_daily_page['has_more'] ); ?>
</div>
<?php
get_footer();
