<?php
/**
 * The base that every module stands on.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Pressylo\Core\Container;
use Pressylo\Core\Installation;
use Pressylo\Core\Module;
use Pressylo\Extension\EncryptedTable;
use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Extension\HealthCheck;
use Pressylo\Extension\Permission;
use Pressylo\Extension\RecurringTask;
use Pressylo\Extension\RetentionRule;
use Pressylo\Platform\Actions\AbilityRegistrar;
use Pressylo\Platform\Actions\IdempotencyKeyRepository;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\AuditLogRepository;
use Pressylo\Platform\Audit\AuditPrivacy;
use Pressylo\Platform\Audit\ExportAuditLog;
use Pressylo\Platform\Audit\ListAuditedActions;
use Pressylo\Platform\Audit\ListAuditLogEntries;
use Pressylo\Platform\Audit\ListRecordHistory;
use Pressylo\Platform\Audit\RecordExport;
use Pressylo\Platform\Audit\WordPressChanges;
use Pressylo\Platform\Crypto\EncryptionKey;
use Pressylo\Platform\Crypto\GetEncryptionKey;
use Pressylo\Platform\Crypto\RenewEncryptionJob;
use Pressylo\Platform\Crypto\ReplaceEncryptionKey;
use Pressylo\Platform\Data\DatabaseUpdater;
use Pressylo\Platform\Forms\ContactForm;
use Pressylo\Platform\Forms\SendContactMessage;
use Pressylo\Platform\Forms\StartPublicForm;
use Pressylo\Platform\Health\GetHealth;
use Pressylo\Platform\Health\ServerHealth;
use Pressylo\Platform\Http\ServicePause;
use Pressylo\Platform\Jobs\JobRepository;
use Pressylo\Platform\Jobs\JobRunner;
use Pressylo\Platform\Jobs\RecurringJobs;
use Pressylo\Platform\Jobs\RestartJob;
use Pressylo\Platform\Limits\RateLimiter;
use Pressylo\Platform\Modules\ListModules;
use Pressylo\Platform\Modules\SetModuleState;
use Pressylo\Platform\Rest\ActionRoutes;
use Pressylo\Platform\Retention\DataRetention;
use Pressylo\Platform\Retention\GetDataRetention;
use Pressylo\Platform\Retention\RemoveOldDataJob;
use Pressylo\Platform\Retention\SetUninstallChoice;
use Pressylo\Platform\Retention\UpdateDataRetention;
use Pressylo\Platform\Settings\GetRegionalSettings;
use Pressylo\Platform\Settings\GetSettings;
use Pressylo\Platform\Settings\UpdateRegionalSettings;
use Pressylo\Platform\Settings\UpdateSettings;
use Pressylo\Platform\Setup\CloseNextSteps;
use Pressylo\Platform\Setup\FinishSetup;
use Pressylo\Platform\Setup\GetSetupProgress;
use Pressylo\Platform\Setup\PrivacyText;
use Pressylo\Platform\Setup\SaveSetupStep;

/**
 * Cannot be switched off.
 */
final class PlatformModule extends Module {

	private const ADDRESS_DAYS     = 90;
	private const ADDRESS_POSITION = 'pressylo_emptied_addresses';

	/**
	 * Its name.
	 */
	public function get_key(): string {
		return 'platform';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Base', 'pressylo' );
	}

	/**
	 * It cannot be switched off.
	 */
	public function is_core(): bool {
		return true;
	}

	/**
	 * Its tables.
	 *
	 * @return Data\Migration[]
	 */
	public function get_migrations(): array {
		return PlatformTables::get_migrations();
	}

	/**
	 * Connects the base with WordPress. Nothing is made before WordPress asks.
	 *
	 * @param Container $container Services.
	 */
	public function start( Container $container ): void {
		add_action( 'admin_init', array( PrivacyText::class, 'add' ) );
		add_action( 'in_plugin_update_message-' . plugin_basename( PRESSYLO_FILE ), ServerHealth::show_update_reminder( ... ) );
		add_action( 'rest_api_init', static fn() => $container->get( ActionRoutes::class )->register() );
		add_action( 'wp_abilities_api_categories_init', static fn() => $container->get( AbilityRegistrar::class )->register_category() );
		add_action( 'wp_abilities_api_init', static fn() => $container->get( AbilityRegistrar::class )->register_abilities() );
		add_action( 'action_scheduler_ensure_recurring_actions', array( RecurringJobs::class, 'schedule' ) );
		// A wake-up that a stopped server left behind counts as failed and is not planned again. The hook above would notice it only the next day.
		add_action( 'action_scheduler_before_process_queue', array( RecurringJobs::class, 'schedule' ) );
		add_action( JobRunner::HOOK, static fn( int $id ) => $container->get( JobRunner::class )->run( $id ) );
		foreach ( RecurringJobs::HOOKS as $interval => $hook ) {
			add_action( $hook, static fn() => $container->get( RecurringJobs::class )->run( $interval ) );
		}
		WordPressChanges::register( $container );
		AuditPrivacy::register( $container );
		ContactForm::start();
	}

	/**
	 * Adds the parts of the base.
	 *
	 * @param ExtensionRegistries $registries All lists.
	 * @param Container           $container  Services.
	 */
	public function register( ExtensionRegistries $registries, Container $container ): void {
		$registries->permissions->add(
			new Permission( 'manage_settings', __( 'Change settings', 'pressylo' ), 'platform', true ),
			new Permission( 'view_audit_log', __( 'See the audit log', 'pressylo' ), 'platform', true ),
			new Permission( 'view_health', __( 'See health', 'pressylo' ), 'platform', true ),
		);
		$registries->actions->add_classes(
			$container,
			StartPublicForm::class,
			SendContactMessage::class,
			GetSettings::class,
			GetRegionalSettings::class,
			UpdateRegionalSettings::class,
			UpdateSettings::class,
			ListModules::class,
			SetModuleState::class,
			GetDataRetention::class,
			UpdateDataRetention::class,
			SetUninstallChoice::class,
			ListAuditLogEntries::class,
			ListAuditedActions::class,
			ExportAuditLog::class,
			RecordExport::class,
			ListRecordHistory::class,
			GetHealth::class,
			RestartJob::class,
			GetEncryptionKey::class,
			ReplaceEncryptionKey::class,
			GetSetupProgress::class,
			SaveSetupStep::class,
			FinishSetup::class,
			CloseNextSteps::class
		);
		$registries->background_jobs->add( $container->get( RemoveOldDataJob::class ), $container->get( RenewEncryptionJob::class ) );
		$registries->encrypted_tables->add( new EncryptedTable( 'idempotency_keys', __( 'Request keys', 'pressylo' ), 'platform', array( 'result_encrypted' => IdempotencyKeyRepository::PURPOSE ) ) );
		$this->add_recurring_tasks( $registries, $container );
		$this->add_retention_rules( $registries, $container );
		$this->add_health_checks( $registries, $container );
	}

	/**
	 * Work of each minute, hour and day.
	 *
	 * @param ExtensionRegistries $registries All lists.
	 * @param Container           $container  Services.
	 */
	private function add_recurring_tasks( ExtensionRegistries $registries, Container $container ): void {
		$registries->recurring_tasks->add(
			new RecurringTask(
				'platform.run_due_jobs',
				__( 'Run waiting jobs', 'pressylo' ),
				'platform',
				'minute',
				static function () use ( $container ): void {
					$container->get( JobRunner::class )->run_due( 15 );
				}
			),
			new RecurringTask( 'platform.delete_rate_limits', __( 'Remove old counters', 'pressylo' ), 'platform', 'hour', static fn() => $container->get( RateLimiter::class )->delete_old() ),
			new RecurringTask( 'platform.delete_idempotency_keys', __( 'Remove old request keys', 'pressylo' ), 'platform', 'day', static fn() => $container->get( IdempotencyKeyRepository::class )->delete_old() ),
			new RecurringTask( 'platform.delete_old_jobs', __( 'Remove finished jobs', 'pressylo' ), 'platform', 'day', static fn() => $container->get( JobRepository::class )->delete_old() ),
			new RecurringTask(
				'platform.renew_encryption',
				__( 'Encrypt everything with the new key', 'pressylo' ),
				'platform',
				'hour',
				static function () use ( $container ): void {
					$key = $container->get( EncryptionKey::class );
					// While work is left, and once more a day later.
					if ( '' === $key->find_problem() && $key->get_old_names() && $key->get_renewed_at() < time() - DAY_IN_SECONDS ) {
						$container->get( JobRunner::class )->add_once( RenewEncryptionJob::KEY );
					}
				}
			),
			new RecurringTask( 'platform.empty_audit_addresses', __( 'Remove internet addresses from the audit log', 'pressylo' ), 'platform', 'day', static fn() => self::empty_addresses( $container->get( AuditLogRepository::class ) ) ),
			new RecurringTask( 'platform.remove_old_data', __( 'Remove old data', 'pressylo' ), 'platform', 'day', static fn() => $container->get( JobRunner::class )->add_once( RemoveOldDataJob::KEY ) ),
		);
	}

	/**
	 * Empties addresses that are older than 90 days, for some seconds. The next
	 * day goes on.
	 *
	 * @param AuditLogRepository $audit_log The entries.
	 */
	private static function empty_addresses( AuditLogRepository $audit_log ): void {
		$ends_at = microtime( true ) + 15;
		do {
			$position = (int) get_option( self::ADDRESS_POSITION, 0 );
			$new      = $audit_log->empty_addresses( $position, DataRetention::get_moment( self::ADDRESS_DAYS ), 5000 );
			update_option( self::ADDRESS_POSITION, $new, false );
		} while ( $new > $position && microtime( true ) < $ends_at );
	}

	/**
	 * How long the audit log is kept.
	 *
	 * @param ExtensionRegistries $registries All lists.
	 * @param Container           $container  Services.
	 */
	private function add_retention_rules( ExtensionRegistries $registries, Container $container ): void {
		$groups = array(
			array( AuditGroup::Editorial, __( 'Audit log: editorial', 'pressylo' ), 3 * 365 ),
			array( AuditGroup::Administration, __( 'Audit log: administration', 'pressylo' ), 3 * 365 ),
			array( AuditGroup::Money, __( 'Audit log: money', 'pressylo' ), 10 * 365 ),
			array( AuditGroup::Security, __( 'Audit log: security', 'pressylo' ), 365 ),
		);
		foreach ( $groups as list( $group, $label, $days ) ) {
			$registries->retention_rules->add(
				new RetentionRule(
					"platform.audit_log_{$group->value}",
					$label,
					'platform',
					$days,
					static fn( string $before ): int => $container->get( AuditLogRepository::class )->count_older( $group, $before ),
					static fn( string $before, int $limit ): int => $container->get( AuditLogRepository::class )->delete_older( $group, $before, $limit ),
					90
				)
			);
		}
	}

	/**
	 * What Health looks at.
	 *
	 * @param ExtensionRegistries $registries All lists.
	 * @param Container           $container  Services.
	 */
	private function add_health_checks( ExtensionRegistries $registries, Container $container ): void {
		$registries->health_checks->add(
			new HealthCheck( 'platform.database', __( 'Database tables', 'pressylo' ), 'platform', static fn(): array => $container->get( DatabaseUpdater::class )->find_missing_parts() ),
			new HealthCheck( 'platform.encryption_key', __( 'Encryption key', 'pressylo' ), 'platform', static fn(): array => array_values( array_filter( array( $container->get( EncryptionKey::class )->find_problem() ) ) ) ),
			new HealthCheck(
				'platform.encryption_key_place',
				__( 'Place of the encryption key', 'pressylo' ),
				'platform',
				static fn(): array => $container->get( EncryptionKey::class )->find_advice(),
				true
			),
			new HealthCheck( 'platform.versions', __( 'Versions with security repairs', 'pressylo' ), 'platform', ServerHealth::find_old_versions( ... ) ),
			new HealthCheck( 'platform.wordpress_update', __( 'Newest WordPress', 'pressylo' ), 'platform', ServerHealth::find_core_update( ... ), true ),
			new HealthCheck( 'platform.disk_space', __( 'Space on the server', 'pressylo' ), 'platform', ServerHealth::find_space_problem( ... ) ),
			new HealthCheck( 'platform.addresses', __( 'Readable addresses', 'pressylo' ), 'platform', ServerHealth::find_address_problem( ... ) ),
			new HealthCheck( 'platform.conflicts', __( 'Conflicts with other plugins', 'pressylo' ), 'platform', ServerHealth::find_conflicts( ... ) ),
			new HealthCheck( 'platform.templates', __( 'Copies of templates', 'pressylo' ), 'platform', ServerHealth::find_old_templates( ... ), true ),
			new HealthCheck( 'platform.backup', __( 'Copies of the website', 'pressylo' ), 'platform', ServerHealth::find_backup_advice( ... ), true ),
			new HealthCheck(
				'platform.site_address',
				__( 'Address of the website', 'pressylo' ),
				'platform',
				static fn(): array => $container->get( Installation::class )->is_original_site() ? array() : array( __( 'This website has another address than before, so Pressylo takes it for a copy.', 'pressylo' ) )
			),
			new HealthCheck( 'platform.services', __( 'Services outside', 'pressylo' ), 'platform', static fn(): array => $container->get( ServicePause::class )->find_problems() ),
			new HealthCheck(
				'platform.jobs',
				__( 'Background jobs', 'pressylo' ),
				'platform',
				static function () use ( $container ): array {
					$problems = array();
					$last_run = $container->get( RecurringJobs::class )->get_last_runs()['minute'] ?? 0;
					if ( time() - $last_run > HOUR_IN_SECONDS ) {
						$problems[] = __( 'Background jobs have not run for more than one hour. Ask your hosting company for a real cron.', 'pressylo' );
					}
					$failed_count = $container->get( JobRepository::class )->count_failed();
					if ( $failed_count > 0 ) {
						/* translators: %s: number of jobs. */
						$problems[] = sprintf( _n( '%s job was given up after several tries.', '%s jobs were given up after several tries.', $failed_count, 'pressylo' ), number_format_i18n( $failed_count ) );
					}
					return $problems;
				}
			),
		);
	}
}
