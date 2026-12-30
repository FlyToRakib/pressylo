<?php
/**
 * Takes over a suggested change.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Workflow;

use Pressylo\Modules\Articles\ArticleWriter;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The readers see it at once.
 */
final class ApprovePendingEdit extends Action {

	/**
	 * What is needed.
	 *
	 * @param PendingEdits          $pending_edits Finds suggestions.
	 * @param PendingEditRepository $edits         All suggestions.
	 * @param ArticleWriter         $writer        Saves articles.
	 */
	public function __construct(
		private readonly PendingEdits $pending_edits,
		private readonly PendingEditRepository $edits,
		private readonly ArticleWriter $writer,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'workflow.approve_pending_edit',
			__( 'Accept a suggested change', 'pressylo' ),
			__( 'Puts a suggested change into the published article.', 'pressylo' ),
			ActionEffect::Write,
			'edit_published_articles',
			InputFields::describe(
				array(
					'pending_edit_id'  => InputFields::id(),
					'version'          => InputFields::id(),
					'article_version'  => InputFields::id(),
					'is_public_update' => InputFields::flag(),
				),
				array( 'pending_edit_id', 'version', 'article_version' )
			),
			PendingEdits::get_schema(),
			AuditGroup::Editorial,
			needs_confirmation: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When it is decided or not allowed.
	 */
	public function run( array $input, ActionContext $context ): array {
		list( $edit, $post, $row ) = $this->pending_edits->find_for_decision( $input['pending_edit_id'], $context->actor );
		if ( ! $this->pending_edits->may_decide( $context->actor, $row ) ) {
			throw ActionException::permission_denied();
		}
		// Somebody may have changed the suggestion a moment ago.
		$edit['lock_version'] = $input['version'];
		$reason               = '';
		$state                = $input['is_public_update'] ? array( 'updated_public_at' => gmdate( 'Y-m-d H:i:s' ) ) : array();
		$context->record_change( $this->writer->save( $post, $row, $input['article_version'], $edit['changes'], $context->actor, state: $state ) );
		$this->edits->update(
			$edit['id'],
			array(
				'status'          => PendingEditRepository::ACCEPTED,
				'decided_by'      => $context->actor->user_id,
				'decision_reason' => $reason,
			),
			$edit['lock_version']
		);
		$context->raise_event(
			'pending_edit_decided',
			array(
				'article_id'      => $post->ID,
				'pending_edit_id' => $edit['id'],
				'user_id'         => $edit['created_by'],
				'is_accepted'     => true,
			)
		);
		return $this->pending_edits->describe( $edit['id'], $context->actor );
	}
}
