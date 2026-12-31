<?php
/**
 * Automations.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Automations;

use Pressylo\Core\Container;
use Pressylo\Core\Module;
use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Extension\Permission;
use Pressylo\Extension\RecordType;
use Pressylo\Extension\RecurringTask;
use Pressylo\Extension\RetentionRule;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Access\Surface;
use Pressylo\Platform\Data\Migration;
use Pressylo\Platform\Events\Events;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * When this happens, do that.
 */
final class AutomationsModule extends Module {

	private const RUN_DAYS = 90;

	/**
	 * Name in code.
	 */
	public function get_key(): string {
		return 'automations';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Automations', 'pressylo' );
	}

	/**
	 * It cannot be switched off. Without an automation it costs nothing.
	 */
	public function is_core(): bool {
		return true;
	}

	/**
	 * It stands on the articles.
	 *
	 * @return string[]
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
				'automations_0001',
				array(
					'automations'     => AutomationRepository::get_table_definition(),
					'automation_runs' => AutomationRunRepository::get_table_definition(),
				)
			),
		);
	}

	/**
	 * Listens to events that somebody waits for.
	 *
	 * @param Container $container Services.
	 */
	public function start( Container $container ): void {
		add_filter( 'pressylo_audit_surface_name', static fn( string $name, string $surface, int $id ): string => Surface::Automation->value === $surface ? (string) ( $container->get( AutomationRepository::class )->find( $id, AccessScope::everything() )['name'] ?? '' ) : $name, 10, 3 );
		add_action(
			Events::ALL,
			static function ( string $event, array $payload ) use ( $container ): void {
				if ( Automations::is_used( $event ) ) {
					$container->get( AutomationRunner::class )->on_event( $event, $payload );
				}
			},
			20,
			2
		);
	}

	/**
	 * Adds the parts of this module.
	 *
	 * @param ExtensionRegistries $registries All lists.
	 * @param Container           $container  Services.
	 */
	public function register( ExtensionRegistries $registries, Container $container ): void {
		$registries->permissions->add( new Permission( 'manage_automations', __( 'Look after automations', 'pressylo' ), 'automations' ) );
		$registries->record_types->add( new RecordType( 'automation', __( 'Automations', 'pressylo' ), 'automations', 'manage_automations' ) );
		$registries->background_jobs->add( $container->get( RunAutomationsJob::class ) );
		$registries->recurring_tasks->add( new RecurringTask( 'automations.run_due', __( 'Begin automations in time', 'pressylo' ), 'automations', 'minute', static fn() => $container->get( AutomationRunner::class )->run_minute() ) );
		$registries->retention_rules->add(
			new RetentionRule(
				'automations.runs',
				__( 'What automations did', 'pressylo' ),
				'automations',
				self::RUN_DAYS,
				static fn( string $before ): int => $container->get( AutomationRunRepository::class )->count_old( $before ),
				static fn( string $before, int $most ): int => $container->get( AutomationRunRepository::class )->delete_old( $before, $most )
			)
		);
		$registries->automation_steps->add( $container->get( NotifyPeople::class ), $container->get( EmailTeam::class ), $container->get( CreateAssignmentStep::class ) );
		$registries->notification_types->add( $container->get( AutomationMessage::class ), $container->get( AutomationPaused::class ) );
		$registries->actions->add_classes(
			$container,
			ListAutomations::class,
			CreateAutomation::class,
			UpdateAutomation::class,
			DeleteAutomation::class,
			TestAutomation::class,
			ListAutomationRuns::class,
			RetryAutomationRun::class
		);
	}
}
