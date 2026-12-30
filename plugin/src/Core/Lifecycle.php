<?php
/**
 * Switching the plugin on and off.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Nothing here prints anything or contacts another server.
 */
final class Lifecycle {

	/**
	 * Hooks of our jobs all start like this.
	 */
	private const JOB_GROUP = 'pressylo';

	/**
	 * Runs when the plugin is switched on. The tables are made on the next
	 * page of wp-admin or by the command, never in this request: another
	 * plugin may still be loading.
	 */
	public static function activate(): void {
		delete_option( 'pressylo_database_problem' );
	}

	/**
	 * Runs when the plugin is switched off. All data stays.
	 */
	public static function deactivate(): void {
		if ( function_exists( 'as_unschedule_all_actions' ) && class_exists( 'ActionScheduler', false ) && \ActionScheduler::is_initialized() ) {
			as_unschedule_all_actions( '', array(), self::JOB_GROUP );
		}
		// Another plugin with the same queue sets it again at its next start.
		wp_unschedule_hook( 'action_scheduler_run_queue' );
	}
}
