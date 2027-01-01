<?php
/**
 * All sections and the search, over the whole page.
 *
 * @package Pressylo_Daily
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pressylo_daily_services = function_exists( 'pressylo_get_page_url' ) ? array_filter(
	array(
		__( 'Latest news', 'pressylo-daily' ) => pressylo_get_page_url( 'latest' ),
		__( 'Newsletter', 'pressylo-daily' )  => pressylo_get_page_url( 'newsletters' ),
		__( 'E-paper', 'pressylo-daily' )     => pressylo_get_page_url( 'epaper' ),
		__( 'Classifieds', 'pressylo-daily' ) => pressylo_get_page_url( 'classifieds' ),
	)
) : array();
?>
<dialog class="pressylo-daily-menu" id="pressylo-daily-menu" aria-label="<?php esc_attr_e( 'All sections', 'pressylo-daily' ); ?>">
	<div class="pressylo-daily-wide">
		<div class="pressylo-daily-masthead__line">
			<?php
			pressylo_daily_show_brand();
			/** The plugin Pressylo prints "Get notifications" here. */
			do_action( 'pressylo_push_button' );
			?>
			<button type="button" class="pressylo-daily-tool" data-close-menu>
				<?php
				pressylo_daily_show_icon( 'close' );
				esc_html_e( 'Close', 'pressylo-daily' );
				?>
			</button>
		</div>
		<?php get_search_form(); ?>
		<nav class="pressylo-daily-menu__columns" aria-label="<?php esc_attr_e( 'Sections with their parts', 'pressylo-daily' ); ?>">
			<?php foreach ( pressylo_daily_get_sections( 40 ) as $pressylo_daily_section ) : ?>
				<div>
					<h2><a href="<?php echo esc_url( $pressylo_daily_section['url'] ); ?>"><?php echo esc_html( $pressylo_daily_section['name'] ); ?></a></h2>
					<?php if ( $pressylo_daily_section['below'] ) : ?>
						<ul class="pressylo-daily-plain-list">
							<?php foreach ( $pressylo_daily_section['below'] as $pressylo_daily_part ) : ?>
								<li><a href="<?php echo esc_url( $pressylo_daily_part['url'] ); ?>"><?php echo esc_html( $pressylo_daily_part['name'] ); ?></a></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</nav>
		<?php if ( $pressylo_daily_services ) : ?>
			<nav aria-labelledby="pressylo-daily-menu-services">
				<h2 id="pressylo-daily-menu-services"><?php esc_html_e( 'Services', 'pressylo-daily' ); ?></h2>
				<ul class="pressylo-daily-plain-list pressylo-daily-menu__services">
					<?php foreach ( $pressylo_daily_services as $pressylo_daily_name => $pressylo_daily_url ) : ?>
						<li><a href="<?php echo esc_url( $pressylo_daily_url ); ?>"><?php echo esc_html( $pressylo_daily_name ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			</nav>
		<?php endif; ?>
	</div>
</dialog>
