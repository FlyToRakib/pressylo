<?php
/**
 * Starts work in the background again that was given up.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Jobs;

use Pressylo\Extension\ExtensionRegistries;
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
 * For work that failed because of something that is repaired now.
 */
final class RestartJob extends Action {

	/**
	 * What is needed.
	 *
	 * @param JobRepository       $jobs       All jobs.
	 * @param JobRunner           $runner     Wakes the job.
	 * @param ExtensionRegistries $registries Names of the kinds.
	 */
	public function __construct(
		private readonly JobRepository $jobs,
		private readonly JobRunner $runner,
		private readonly ExtensionRegistries $registries,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'platform.restart_job',
			__( 'Start a job again', 'pressylo' ),
			__( 'Starts work in the background again that was given up after several tries. It goes on where it stopped.', 'pressylo' ),
			ActionEffect::Write,
			'manage_settings',
			InputFields::describe( array( 'job_id' => InputFields::id() ) ),
			InputFields::describe( array( 'job_id' => InputFields::id() ) ),
			AuditGroup::Administration
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When this job was not given up.
	 */
	public function run( array $input, ActionContext $context ): array {
		$job = $this->jobs->find( $input['job_id'], AccessScope::everything() );
		if ( ! $job || ! $this->jobs->restart( $job['id'] ) ) {
			throw ActionException::not_found();
		}
		$label = $this->registries->background_jobs->find( $job['job_type'] )?->get_label() ?? $job['job_type'];
		$context->record_change( RecordChange::create( 'background_job', $job['id'], $label, array( 'status' => 'failed' ), array( 'status' => 'waiting' ) ) );
		$this->runner->wake_later( $job['id'], $job['priority'] );
		return array( 'job_id' => $job['id'] );
	}
}
