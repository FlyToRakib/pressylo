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

foreach ( array( 'pressylo_newsletter_form', 'pressylo_poll' ) as $pressylo_daily_hook ) {
	if ( has_action( $pressylo_daily_hook ) ) {
		echo '<section class="pressylo-daily-service">';
		do_action( $pressylo_daily_hook ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- Two names, written above.
		echo '</section>';
	}
}
