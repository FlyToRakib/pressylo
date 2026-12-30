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
use Pressylo\Extension\HealthCheck;
use Pressylo\Extension\Permission;
use Pressylo\Extension\PublicEvent;
use Pressylo\Extension\RecurringTask;
use Pressylo\Extension\RetentionRule;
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
	 * Modules it needs.
	 *
	 * @return list<string>
	 */
	public function get_required_modules(): array {
		return array( 'articles' );
	}

	/**
	 * Its tables.
	 *
	 * @return Migration[]
	 */
	public function get_migrations(): array {
		return array(
			new Migration(
				'analytics_0001',
				array(
					'metric_events'        => MetricEventRepository::get_table_definition(),
					'article_daily_stats'  => ArticleStatRepository::get_table_definition(),
					'referrer_daily_stats' => ReferrerStatRepository::get_table_definition(),
					'recent_views'         => RecentViewRepository::get_table_definition(),
					'search_terms'         => SearchTermRepository::get_table_definition(),
				)
			),
		);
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
		add_action( 'wp_enqueue_scripts', static fn() => $container->get( GoogleTag::class )->enqueue() );
		add_action( 'pressylo_visits_counted', static fn( array $visits ) => $container->get( VisitCounter::class )->count( array_values( $visits ) ) );
		add_filter( 'pressylo_most_read', static fn( array $ids, array $args ): array => $container->get( MostRead::class )->add_to_theme( array_values( $ids ), $args ), 10, 2 );
		add_action(
			'deleted_post',
			static function ( int $id ) use ( $container ): void {
				$container->get( ArticleStatRepository::class )->forget( $id );
				$container->get( ReferrerStatRepository::class )->forget( $id );
			}
		);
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
		$registries->permissions->add(
			new Permission( 'view_analytics', __( 'See numbers of readers', 'pressylo' ), 'analytics' ),
			new Permission( 'view_staff_analytics', __( 'See numbers of colleagues', 'pressylo' ), 'analytics' )
		);
		$registries->settings_sections->add( VisitCounting::describe_section() );
		$registries->recurring_tasks->add(
			new RecurringTask( 'analytics.add_up_visits', __( 'Add up visits', 'pressylo' ), 'analytics', 'minute', static fn() => $container->get( VisitProcessor::class )->run() ),
			new RecurringTask( 'analytics.join_old_numbers', __( 'Join old numbers', 'pressylo' ), 'analytics', 'day', static fn() => $container->get( OldNumbers::class )->run() ),
			new RecurringTask( 'analytics.send_weekly_report', __( 'Send the weekly report', 'pressylo' ), 'analytics', 'day', WeeklyReport::start( ... ) )
		);
		$registries->retention_rules->add( new RetentionRule( 'analytics.search_terms', __( 'What readers searched for', 'pressylo' ), 'analytics', 180, static fn( string $moment ): int => $container->get( SearchTermRepository::class )->count_older( $moment ), static fn( string $moment, int $most ): int => $container->get( SearchTermRepository::class )->delete_older( $moment, $most ) ) );
		$registries->health_checks->add( new HealthCheck( 'analytics.google', __( 'Google Analytics', 'pressylo' ), 'analytics', static fn(): array => $container->get( GoogleTag::class )->find_problems() ) );
		$registries->notification_types->add( $container->get( WeeklyReport::class ) );
		$registries->public_events->add(
			new PublicEvent( 'week_ended', __( 'A week is over, the report is ready', 'pressylo' ), 'analytics' )
		);
		$registries->actions->add_classes( $container, GetNewsroomOverview::class, GetArticleReport::class, ListMostRead::class, GetProductionReport::class );
	}
}
