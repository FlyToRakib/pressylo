<?php
/**
 * One notice that names the plugin. It can be closed for ever.
 *
 * @package Pressylo_Daily
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shows it to administrators on the page of the themes.
 */
function pressylo_daily_show_plugin_notice(): void {
	$screen = get_current_screen();
	if ( pressylo_daily_has_plugin() || ! $screen || 'themes' !== $screen->id || ! current_user_can( 'install_plugins' ) || get_theme_mod( 'is_plugin_notice_closed' ) ) {
		return;
	}
	printf(
		'<div class="notice notice-info"><p>%s</p><p><a class="button button-primary" href="%s">%s</a> <a class="button" href="%s">%s</a></p></div>',
		esc_html__( 'Pressylo Daily works alone. With the free plugin Pressylo it also gets live blogs, corrections, ads, bylines for several authors and a place to work for the whole team.', 'pressylo-daily' ),
		esc_url( self_admin_url( 'plugin-install.php?s=pressylo&tab=search&type=term' ) ),
		esc_html__( 'Look at the plugin', 'pressylo-daily' ),
		esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=pressylo_daily_close_notice' ), 'pressylo_daily_close_notice' ) ),
		esc_html__( 'Do not show this again', 'pressylo-daily' )
	);
}
add_action( 'admin_notices', 'pressylo_daily_show_plugin_notice' );

/**
 * Closes it.
 */
function pressylo_daily_close_plugin_notice(): void {
	check_admin_referer( 'pressylo_daily_close_notice' );
	if ( current_user_can( 'install_plugins' ) ) {
		set_theme_mod( 'is_plugin_notice_closed', true );
	}
	wp_safe_redirect( admin_url( 'themes.php' ) );
	exit;
}
add_action( 'admin_post_pressylo_daily_close_notice', 'pressylo_daily_close_plugin_notice' );
