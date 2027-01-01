<?php
/**
 * Everything a module or an add-on can add.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Extension;

use Closure;
use LogicException;
use Pressylo\Platform\Actions\ActionRegistry;
use Pressylo\Platform\Jobs\BackgroundJob;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The public extension API. PRESSYLO_EXTENSION_API is raised when something here
 * changes in a way that breaks an add-on.
 */
final readonly class ExtensionRegistries {

	/**
	 * See Action.
	 *
	 * @var ActionRegistry
	 */
	public ActionRegistry $actions;

	/**
	 * See BackgroundJob.
	 *
	 * @var Registry<BackgroundJob>
	 */
	public Registry $background_jobs;

	/**
	 * See Permission.
	 *
	 * @var Registry<Permission>
	 */
	public Registry $permissions;

	/**
	 * See RecordType.
	 *
	 * @var Registry<RecordType>
	 */
	public Registry $record_types;

	/**
	 * See SettingsSection.
	 *
	 * @var Registry<SettingsSection>
	 */
	public Registry $settings_sections;

	/**
	 * See RecurringTask.
	 *
	 * @var Registry<RecurringTask>
	 */
	public Registry $recurring_tasks;

	/**
	 * See HealthCheck.
	 *
	 * @var Registry<HealthCheck>
	 */
	public Registry $health_checks;

	/**
	 * See RetentionRule.
	 *
	 * @var Registry<RetentionRule>
	 */
	public Registry $retention_rules;

	/**
	 * See EncryptedTable.
	 *
	 * @var Registry<EncryptedTable>
	 */
	public Registry $encrypted_tables;

	/**
	 * See SearchProvider.
	 *
	 * @var Registry<SearchProvider>
	 */
	public Registry $search_providers;

	/**
	 * See NotificationType.
	 *
	 * @var Registry<NotificationType>
	 */
	public Registry $notification_types;

	/**
	 * See EmailText.
	 *
	 * @var Registry<EmailText>
	 */
	public Registry $email_texts;

	/**
	 * See InboxSource.
	 *
	 * @var Registry<InboxSource>
	 */
	public Registry $inbox_sources;

	/**
	 * See PublicEvent.
	 *
	 * @var Registry<PublicEvent>
	 */
	public Registry $public_events;

	/**
	 * See AutomationStep.
	 *
	 * @var Registry<AutomationStep>
	 */
	public Registry $automation_steps;

	/**
	 * Lets the modules add their parts, once.
	 *
	 * @var Closure(): void
	 */
	private Closure $load;

	/**
	 * Empty lists. The modules fill them when something is looked up for the
	 * first time. Otherwise making one service could make all others while the
	 * first one is not ready.
	 *
	 * @param (Closure(ExtensionRegistries): void)|null $fill Lets the modules add their parts.
	 */
	public function __construct( ?Closure $fill = null ) {
		$this->load               = function () use ( &$fill ): void {
			$work = $fill;
			if ( ! $work ) {
				return;
			}
			$fill = null;
			try {
				$work( $this );
			} catch ( LogicException $error ) {
				// It was too early.
				$fill = $work;
				throw $error;
			}
		};
		$this->actions            = new ActionRegistry( $this->load );
		$this->background_jobs    = new Registry( BackgroundJob::class, $this->load );
		$this->permissions        = new Registry( Permission::class, $this->load );
		$this->record_types       = new Registry( RecordType::class, $this->load );
		$this->settings_sections  = new Registry( SettingsSection::class, $this->load );
		$this->recurring_tasks    = new Registry( RecurringTask::class, $this->load );
		$this->health_checks      = new Registry( HealthCheck::class, $this->load );
		$this->retention_rules    = new Registry( RetentionRule::class, $this->load );
		$this->encrypted_tables   = new Registry( EncryptedTable::class, $this->load );
		$this->search_providers   = new Registry( SearchProvider::class, $this->load );
		$this->notification_types = new Registry( NotificationType::class, $this->load );
		$this->email_texts        = new Registry( EmailText::class, $this->load );
		$this->inbox_sources      = new Registry( InboxSource::class, $this->load );
		$this->public_events      = new Registry( PublicEvent::class, $this->load );
		$this->automation_steps   = new Registry( AutomationStep::class, $this->load );
	}

	/**
	 * Makes sure that all modules have added their parts.
	 */
	public function load(): void {
		( $this->load )();
	}
}
