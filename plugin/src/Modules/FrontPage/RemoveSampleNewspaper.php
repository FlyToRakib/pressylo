<?php
/**
 * Removes the sample newspaper.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\FrontPage;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;
use Pressylo\Platform\Jobs\JobRunner;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A job does it, so nobody waits.
 */
final class RemoveSampleNewspaper extends Action {

	/**
	 * What is needed.
	 *
	 * @param SampleNewspaper $sample The samples.
	 * @param JobRunner       $jobs   Does it.
	 */
	public function __construct(
		private readonly SampleNewspaper $sample,
		private readonly JobRunner $jobs,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'front_page.remove_sample_newspaper',
			__( 'Remove the sample newspaper', 'pressylo' ),
			__( 'Removes exactly the sample articles, their pictures, and sections, topics and authors that nobody else uses.', 'pressylo' ),
			ActionEffect::Write,
			'manage_settings',
			InputFields::describe( array() ),
			GetSampleNewspaper::get_output_schema(),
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
	 */
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundBeforeLastUsed -- It is always about all of them.
		if ( 'ready' === $this->sample->describe()['state'] ) {
			$this->sample->set_state( 'removing' );
			$this->jobs->add( RemoveSampleArticlesJob::KEY, array(), $context->actor->user_id );
			$context->record_change( RecordChange::create( 'sample_newspaper', 0, __( 'Sample newspaper', 'pressylo' ), array( 'state' => 'ready' ), array( 'state' => 'removing' ) ) );
		}
		return $this->sample->describe();
	}
}
