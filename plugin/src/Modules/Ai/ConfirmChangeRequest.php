<?php
/**
 * Carries out a change that AI has prepared.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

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
 * With the rights of the person who says yes, checked again now.
 */
final class ConfirmChangeRequest extends Action {

	/**
	 * What is needed.
	 *
	 * @param ChangeRequestRepository $requests What waits.
	 * @param ChangeRequests          $changes  Describes and carries out changes.
	 */
	public function __construct(
		private readonly ChangeRequestRepository $requests,
		private readonly ChangeRequests $changes,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'ai.confirm_change_request',
			__( 'Confirm a change of AI', 'pressylo' ),
			__( 'Does what AI has prepared.', 'pressylo' ),
			ActionEffect::Write,
			'access_newsroom',
			InputFields::describe( array( 'change_id' => InputFields::id() ) ),
			InputFields::describe( ChangeRequests::get_fields() ),
			AuditGroup::Editorial,
			is_interactive_only: true,
			saves_itself: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When there is no such change.
	 */
	public function run( array $input, ActionContext $context ): array {
		$user_id = $context->actor->user_id;
		$row     = $this->requests->find_own( $input['change_id'], $user_id ) ?? throw ActionException::not_found();
		$this->changes->carry_out( $row, $context->actor );
		$context->record_change( RecordChange::create( 'change_request', $row['id'], $row['action'], array( 'status' => 'waiting' ), array( 'status' => 'done' ) ) );
		return $this->changes->describe( $this->requests->find_own( $row['id'], $user_id ) ?? $row );
	}
}
