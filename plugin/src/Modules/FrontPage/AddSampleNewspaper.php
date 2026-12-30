<?php
/**
 * Adds the sample newspaper.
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
final class AddSampleNewspaper extends Action {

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
			'front_page.add_sample_newspaper',
			__( 'Add the sample newspaper', 'pressylo' ),
			__( 'Adds about 40 invented articles with pictures, sections and authors, all marked as samples. Search engines do not get them.', 'pressylo' ),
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
		if ( 'none' === $this->sample->describe()['state'] ) {
			$this->sample->set_state( 'adding' );
			$this->jobs->add( AddSampleArticlesJob::KEY, array(), $context->actor->user_id );
			$context->record_change( RecordChange::create( 'sample_newspaper', 0, __( 'Sample newspaper', 'pressylo' ), array( 'state' => 'none' ), array( 'state' => 'adding' ) ) );
		}
		return $this->sample->describe();
	}
}
