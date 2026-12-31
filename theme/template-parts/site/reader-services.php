<?php
/**
 * E-paper, newsletter and poll, when the plugin offers them.
 *
 * @package Pressylo_Daily
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pressylo_daily_edition = pressylo_daily_ask_plugin( 'epaper_editions', array( 'limit' => 1 ) )[0] ?? array();
if ( ! empty( $pressylo_daily_edition['cover'] ) ) :
	?>
	<section class="pressylo-daily-service pressylo-daily-service--epaper">
		<h2><?php esc_html_e( 'E-paper', 'pressylo-daily' ); ?></h2>
		<a href="<?php echo esc_url( $pressylo_daily_edition['url'] ); ?>">
			<img src="<?php echo esc_url( $pressylo_daily_edition['cover']['small_url'] ); ?>" alt="" width="<?php echo (int) $pressylo_daily_edition['cover']['width']; ?>" height="<?php echo (int) $pressylo_daily_edition['cover']['height']; ?>" loading="lazy">
			<span><?php echo esc_html( $pressylo_daily_edition['title'] ); ?></span>
		</a>
	</section>
	<?php
endif;

$pressylo_daily_services = array(
	'pressylo_newsletter_form' => __( 'Newsletter', 'pressylo-daily' ),
	'pressylo_poll'            => __( 'Your opinion', 'pressylo-daily' ),
);
foreach ( $pressylo_daily_services as $pressylo_daily_hook => $pressylo_daily_title ) {
	ob_start();
	do_action( $pressylo_daily_hook ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- Two names, written above.
	$pressylo_daily_form = trim( (string) ob_get_clean() );
	if ( '' !== $pressylo_daily_form ) {
		echo '<section class="pressylo-daily-service"><h2>' . esc_html( $pressylo_daily_title ) . '</h2>' . $pressylo_daily_form . '</section>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- A form of the plugin, which escapes it.
	}
}
