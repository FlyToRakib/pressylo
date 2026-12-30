<?php
/**
 * Action: do failed steps again.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Automations;

use Pressylo\Platform\Access\AccessScope;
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
 * What was done is not repeated.
 */
final class RetryAutomationRun extends Action {

	/**
	 * What is needed.
	 *
	 * @param AutomationRunRepository $runs   What was done.
	 * @param AutomationRunner        $runner Runs it.
	 */
	public function __construct(
		private readonly AutomationRunRepository $runs,
		private readonly AutomationRunner $runner,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'automations.retry_automation_run',
			__( 'Try failed steps again', 'pressylo' ),
			__( 'Repeats only the failed steps of a run.', 'pressylo' ),
			ActionEffect::Write,
			'manage_automations',
			InputFields::describe( array( 'run_id' => InputFields::id() ) ),
			InputFields::describe( array( 'is_waiting' => InputFields::flag() ) ),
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
	 * @throws ActionException When nothing has failed.
	 */
	public function run( array $input, ActionContext $context ): array {
		$run = $this->runs->find( $input['run_id'], AccessScope::everything() ) ?? throw ActionException::not_found();
		$this->runner->retry( $run );
		$context->record_change( RecordChange::create( 'automation', $run['automation_id'], '', array( 'status' => $run['status'] ), array( 'status' => 'waiting' ) ) );
		return array( 'is_waiting' => true );
	}
}
