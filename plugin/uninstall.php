<?php
/**
 * Runs when somebody deletes the plugin.
 *
 * Jobs and values that can be made again always go. Everything else goes only
 * when the owner has chosen it before. Articles, pictures, comments, sections
 * and accounts are never deleted.
 *
 * @package Pressylo
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Cleans one website.
 */
function pressylo_uninstall_site() {
	global $wpdb;

	$core = get_option( 'pressylo_core' );

	// phpcs:disable WordPress.DB.DirectDatabaseQuery -- WordPress has no functions for tables, and nothing is cached here.
	$group_table = $wpdb->prefix . 'actionscheduler_groups';
	if ( $group_table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $group_table ) ) ) ) {
		$wpdb->query( $wpdb->prepare( 'DELETE l FROM %i l JOIN %i a ON a.action_id = l.action_id JOIN %i g ON g.group_id = a.group_id WHERE g.slug = %s', $wpdb->prefix . 'actionscheduler_logs', $wpdb->prefix . 'actionscheduler_actions', $group_table, 'pressylo' ) );
		$wpdb->query( $wpdb->prepare( 'DELETE a FROM %i a JOIN %i g ON g.group_id = a.group_id WHERE g.slug = %s', $wpdb->prefix . 'actionscheduler_actions', $group_table, 'pressylo' ) );
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE slug = %s', $group_table, 'pressylo' ) );
	}

	foreach ( array( 'pressylo_action_map', 'pressylo_database_problem', 'pressylo_last_job_runs', 'pressylo_old_articles_prepared', 'pressylo_recent_errors' ) as $option ) {
		delete_option( $option );
	}
	if ( ! is_array( $core ) || empty( $core['delete_data'] ) ) {
		return;
	}

	foreach ( $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $wpdb->prefix . 'pressylo_' ) . '%' ) ) as $table ) {
		$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange -- The owner has chosen it.
	}
	foreach ( array( 'pressylo_', '_transient_pressylo_', '_transient_timeout_pressylo_', '_site_transient_pressylo_', '_site_transient_timeout_pressylo_' ) as $start ) {
		foreach ( $wpdb->get_col( $wpdb->prepare( 'SELECT option_name FROM %i WHERE option_name LIKE %s', $wpdb->options, $wpdb->esc_like( $start ) . '%' ) ) as $option ) {
			delete_option( $option );
		}
	}
	// phpcs:enable

	// Files that it has made. Pictures of the media library stay.
	$folder = wp_upload_dir( null, false )['basedir'] . '/pressylo';
	if ( is_dir( $folder ) ) {
		require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php';
		( new WP_Filesystem_Direct( null ) )->delete( $folder, true );
	}

	foreach ( array_keys( wp_roles()->roles ) as $role ) {
		if ( str_starts_with( $role, 'pressylo_' ) ) {
			remove_role( $role );
		}
	}
	foreach ( array( 'pressylo_account_status', 'pressylo_preferences', 'pressylo_notification_schedule' ) as $key ) {
		delete_metadata( 'user', 0, $wpdb->get_blog_prefix() . $key, '', true );
	}
	$keys = array(
		'user'    => array( 'pressylo_known_devices' ),
		'post'    => array( '_pressylo_secret_name', '_pressylo_watermark', 'pressylo_sample' ),
		'term'    => array( 'pressylo_moves_to', 'pressylo_old_path', 'pressylo_sample', 'pressylo_workflow' ),
		'comment' => array( 'pressylo_is_highlighted' ),
	);
	foreach ( $keys as $kind => $names ) {
		foreach ( $names as $key ) {
			delete_metadata( $kind, 0, $key, '', true );
		}
	}

	// Collections of the media library. The plugin is off, so WordPress has to hear of them first.
	register_taxonomy( 'pressylo_collection', 'attachment', array( 'public' => false ) );
	$collections = get_terms(
		array(
			'taxonomy'   => 'pressylo_collection',
			'hide_empty' => false,
			'fields'     => 'ids',
		)
	);
	foreach ( is_array( $collections ) ? $collections : array() as $collection_id ) {
		wp_delete_term( $collection_id, 'pressylo_collection' );
	}
}

if ( is_multisite() ) {
	foreach ( get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	) as $pressylo_site_id ) {
		switch_to_blog( $pressylo_site_id );
		pressylo_uninstall_site();
		restore_current_blog();
	}
} else {
	pressylo_uninstall_site();
}
