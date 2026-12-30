<?php
/**
 * Goes on with a draft that had to stop.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use Pressylo\Modules\Articles\Articles;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;
use Pressylo\Platform\Jobs\JobRunner;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Finished steps are not done again.
 */
final class ContinueAiDraft extends Action {

	/**
	 * What is needed.
	 *
	 * @param Articles          $articles Finds articles.
	 * @param AiDraftRepository $drafts   What AI writes.
	 * @param JobRunner         $jobs     Works in the background.
	 */
	public function __construct(
		private readonly Articles $articles,
		private readonly AiDraftRepository $drafts,
		private readonly JobRunner $jobs,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'ai.continue_ai_draft',
			__( 'Continue a draft of AI', 'pressylo' ),
			__( 'Goes on where writing had to stop.', 'pressylo' ),
			ActionEffect::Write,
			'use_ai',
			InputFields::describe( array( 'article_id' => InputFields::id() ) ),
			InputFields::describe( array( 'status' => array( 'type' => 'string' ) ) ),
			AuditGroup::Editorial,
			calls_per_minute: 10
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When nothing has stopped.
	 */
	public function run( array $input, ActionContext $context ): array {
		$post  = $this->articles->find_editable( $input['article_id'], $context->actor )[0];
		$draft = $this->drafts->find_for( $post->ID );
		if ( ! $draft || 'failed' !== $draft['status'] ) {
			throw ActionException::not_found();
		}
		$this->drafts->update(
			$draft['id'],
			array(
				'status'  => 'working',
				'problem' => '',
			),
			$draft['lock_version']
		);
		$this->jobs->add( WriteDraftJob::KEY, array( 'draft_id' => $draft['id'] ), $context->actor->user_id );
		$context->record_change( RecordChange::create( 'post', $post->ID, $post->post_title, array( 'ai_draft' => 'failed' ), array( 'ai_draft' => 'working' ) ) );
		return array( 'status' => 'working' );
	}
}
