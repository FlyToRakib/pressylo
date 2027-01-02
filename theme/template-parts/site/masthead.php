<?php
/**
 * Name, date, tools and sections.
 *
 * @package Pressylo_Daily
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pressylo_daily_classes = 'pressylo-daily-masthead--' . pressylo_daily_get_setting( 'masthead_style' );
if ( pressylo_daily_get_setting( 'is_header_sticky' ) ) {
	$pressylo_daily_classes .= ' is-sticky';
}
?>
<header class="pressylo-daily-masthead <?php echo esc_attr( $pressylo_daily_classes ); ?>">
	<div class="pressylo-daily-wide pressylo-daily-masthead__line">
		<?php pressylo_daily_show_brand( true ); ?>
		<div class="pressylo-daily-today">
			<?php foreach ( array_values( pressylo_daily_get_date_line() ) as $pressylo_daily_number => $pressylo_daily_day ) : ?>
				<div data-date="<?php echo esc_attr( $pressylo_daily_day['date'] ); ?>"<?php echo $pressylo_daily_number ? ' hidden' : ''; ?>>
					<span><?php echo esc_html( $pressylo_daily_day['label'] ); ?></span>
					<?php if ( '' !== $pressylo_daily_day['second_label'] ) : ?>
						<span><?php echo esc_html( $pressylo_daily_day['second_label'] ); ?></span>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>
		<div class="pressylo-daily-masthead__tools">
			<a class="pressylo-daily-tool" href="<?php echo esc_url( home_url( '/?s=' ) ); ?>" data-open-menu="search">
				<?php pressylo_daily_show_icon( 'search' ); ?>
				<span class="screen-reader-text"><?php esc_html_e( 'Search', 'pressylo-daily' ); ?></span>
			</a>
			<?php if ( 'device' === pressylo_daily_get_setting( 'color_mode' ) ) : ?>
				<button type="button" class="pressylo-daily-tool pressylo-daily-needs-script" data-color-mode-switch>
					<?php
					// Both are in the page and CSS shows what a press leads to, so one cached page fits both modes.
					pressylo_daily_show_icon( 'moon' );
					pressylo_daily_show_icon( 'sun' );
					?>
					<span class="screen-reader-text"><?php esc_html_e( 'Light or dark', 'pressylo-daily' ); ?></span>
				</button>
			<?php endif; ?>
			<?php
			/** The plugin Pressylo prints the menu of the reader here. */
			do_action( 'pressylo_reader_menu' );
			?>
			<button type="button" class="pressylo-daily-tool pressylo-daily-needs-script" data-open-menu aria-haspopup="dialog" aria-label="<?php esc_attr_e( 'All sections', 'pressylo-daily' ); ?>">
				<?php pressylo_daily_show_icon( 'menu' ); ?>
				<span class="pressylo-daily-tool__word"><?php esc_html_e( 'All', 'pressylo-daily' ); ?></span>
			</button>
			<a class="pressylo-daily-tool pressylo-daily-without-script" href="#all-sections" aria-label="<?php esc_attr_e( 'All sections', 'pressylo-daily' ); ?>">
				<?php pressylo_daily_show_icon( 'menu' ); ?>
				<span class="pressylo-daily-tool__word"><?php esc_html_e( 'All', 'pressylo-daily' ); ?></span>
			</a>
		</div>
	</div>
	<nav class="pressylo-daily-wide pressylo-daily-sections" aria-label="<?php esc_attr_e( 'Sections', 'pressylo-daily' ); ?>">
		<?php pressylo_daily_show_sections(); ?>
	</nav>
	<?php if ( is_singular( 'post' ) ) : ?>
		<div class="pressylo-daily-progress" aria-hidden="true"></div>
	<?php endif; ?>
</header>
