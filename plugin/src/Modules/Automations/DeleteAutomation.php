<?php
/**
 * Action: delete an automation.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Automations;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * With its list of what was done.
 */
final class DeleteAutomation extends Action {

	/**
	 * What is needed.
	 *
	 * @param Automations             $automations Their rules.
	 * @param AutomationRepository    $table       All automations.
	 * @param AutomationRunRepository $runs        What was done.
	 */
	public function __construct(
		private readonly Automations $automations,
		private readonly AutomationRepository $table,
		private readonly AutomationRunRepository $runs,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'automations.delete_automation',
			__( 'Delete an automation', 'pressylo' ),
			__( 'Removes an automation. What it has done stays.', 'pressylo' ),
			ActionEffect::Destructive,
			'manage_automations',
			InputFields::describe( array( 'automation_id' => InputFields::id() ) ),
			InputFields::describe( array( 'is_deleted' => InputFields::flag() ) ),
			AuditGroup::Administration,
			is_interactive_only: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When it does not exist.
	 */
	public function run( array $input, ActionContext $context ): array {
		$automation = $this->automations->find( $input['automation_id'] );
		$this->table->forget( $automation['id'] );
		$this->runs->forget_automation( $automation['id'] );
		$this->automations->remember_events();
		$context->record_change( RecordChange::create( 'automation', $automation['id'], $automation['name'], array( 'is_active' => $automation['is_active'] ), array() ) );
		return array( 'is_deleted' => true );
	}
}
