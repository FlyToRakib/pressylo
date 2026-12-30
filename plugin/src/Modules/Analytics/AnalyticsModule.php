<?php
/**
 * Counting of visits.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Analytics;

use Pressylo\Core\Container;
use Pressylo\Core\Module;
use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Extension\Permission;
use Pressylo\Extension\RecurringTask;
use Pressylo\Platform\Data\Migration;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Own numbers without cookies and without a profile of anybody.
 */
final class AnalyticsModule extends Module {

	/**
	 * Name in code.
	 */
	public function get_key(): string {
		return 'analytics';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Analytics', 'pressylo' );
	}

	/**
	 * What it is good for.
	 */
	public function get_description(): string {
		return __( 'Count visits and ads on your own website, without cookies.', 'pressylo' );
	}

	/**
	 * Its tables.
	 *
	 * @return Migration[]
	 */
	public function get_migrations(): array {
		return array( new Migration( 'analytics_0001', array( 'metric_events' => MetricEventRepository::get_table_definition() ) ) );
	}

	/**
	 * Connects it with WordPress.
	 *
	 * @param Container $container Services.
	 */
	public function start( Container $container ): void {
		if ( VisitReceiver::is_message() ) {
			// Settings can be read from "init" on. Nothing else is needed for the answer.
			add_action( 'init', static fn() => self::answer_message( $container ), 2 );
			return;
		}
		// Before the script of the ads, which reports to it.
		add_action( 'wp_enqueue_scripts', static fn() => $container->get( VisitCounting::class )->enqueue(), 5 );
	}

	/**
	 * Keeps the message of a visit and ends the request.
	 *
	 * @param Container $container Services.
	 */
	private static function answer_message( Container $container ): never {
		if ( ! $container->get( VisitCounting::class )->is_on() ) {
			status_header( 404 );
			exit;
		}
		$container->get( VisitReceiver::class )->answer();
	}

	/**
	 * Adds the parts of this module.
	 *
	 * @param ExtensionRegistries $registries All lists.
	 * @param Container           $container  Services.
	 */
	public function register( ExtensionRegistries $registries, Container $container ): void {
		$registries->permissions->add( new Permission( 'view_analytics', __( 'See numbers of readers', 'pressylo' ), 'analytics' ) );
		$registries->settings_sections->add( VisitCounting::describe_section() );
		$registries->recurring_tasks->add( new RecurringTask( 'analytics.add_up_visits', __( 'Add up visits', 'pressylo' ), 'analytics', 'minute', static fn() => $container->get( VisitProcessor::class )->run() ) );
	}
}
