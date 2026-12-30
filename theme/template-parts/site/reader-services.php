<?php
/**
 * Newsletter and poll, when the plugin offers them.
 *
 * @package Pressylo_Daily
 * @version 0.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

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
