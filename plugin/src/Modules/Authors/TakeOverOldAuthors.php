<?php
/**
 * Begins to take over the authors of another plugin.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Authors;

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
final class TakeOverOldAuthors extends Action {

	/**
	 * What is needed.
	 *
	 * @param OldAuthors $old_authors Finds them.
	 * @param JobRunner  $jobs        Does it.
	 */
	public function __construct(
		private readonly OldAuthors $old_authors,
		private readonly JobRunner $jobs,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'authors.take_over_old_authors',
			__( 'Take over authors of another plugin', 'pressylo' ),
			__( 'Gives articles the authors that Co-Authors Plus or PublishPress Authors knows. Bylines that were chosen in the Newsroom stay, and the data of the other plugin is not changed.', 'pressylo' ),
			ActionEffect::Write,
			'manage_authors',
			InputFields::describe( array() ),
			GetOldAuthors::get_output_schema(),
			AuditGroup::Editorial
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Empty.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundBeforeLastUsed -- There is nothing to send.
		$found = $this->old_authors->describe();
		if ( 'none' === $found['state'] && $found['article_count'] ) {
			$this->old_authors->set_state( 'running' );
			$this->jobs->add( TakeOverOldAuthorsJob::KEY, array( 'user_id' => $context->actor->user_id ), $context->actor->user_id );
			$context->record_change( RecordChange::create( 'author_profile', 0, __( 'Authors of another plugin', 'pressylo' ), array(), array( 'articles' => $found['article_count'] ) ) );
		}
		return $this->old_authors->describe();
	}
}
