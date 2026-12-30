<?php
/**
 * Refuses a suggested change.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Workflow;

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
 * Whoever suggested it can also take it back this way.
 */
final class RejectPendingEdit extends Action {

	/**
	 * What is needed.
	 *
	 * @param PendingEdits          $pending_edits Finds suggestions.
	 * @param PendingEditRepository $edits         All suggestions.
	 */
	public function __construct(
		private readonly PendingEdits $pending_edits,
		private readonly PendingEditRepository $edits,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'workflow.reject_pending_edit',
			__( 'Refuse a suggested change', 'pressylo' ),
			__( 'Refuses a suggested change with a reason, or takes back an own one.', 'pressylo' ),
			ActionEffect::Write,
			'access_newsroom',
			InputFields::describe(
				array(
					'pending_edit_id' => InputFields::id(),
					'version'         => InputFields::id(),
					'reason'          => InputFields::text( 500 ),
				),
				array( 'pending_edit_id', 'version' )
			),
			PendingEdits::get_schema(),
			AuditGroup::Editorial
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When it is decided, not allowed or without a reason.
	 */
	public function run( array $input, ActionContext $context ): array {
		list( $edit, $post, $row ) = $this->pending_edits->find_for_decision( $input['pending_edit_id'], $context->actor );

		$is_own = $edit['created_by'] === $context->actor->user_id;
		$reason = trim( sanitize_textarea_field( $input['reason'] ) );
		if ( ! $is_own && ! $this->pending_edits->may_decide( $context->actor, $row ) ) {
			throw ActionException::permission_denied();
		}
		if ( ! $is_own && '' === $reason ) {
			throw ActionException::invalid_input( array( 'reason' => esc_html__( 'Please write why.', 'pressylo' ) ) );
		}
		$edit['lock_version'] = $input['version'];
		$context->record_change( RecordChange::create( 'post', $post->ID, $post->post_title, array( 'suggested_change' => array_keys( $edit['changes'] ) ), array(), $reason ) );
		$this->edits->update(
			$edit['id'],
			array(
				'status'          => PendingEditRepository::REJECTED,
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
				'is_accepted'     => false,
			)
		);
		return $this->pending_edits->describe( $edit['id'], $context->actor );
	}
}
