<?php
/**
 * Says no to an assignment.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Assignments;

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
 * With a reason.
 */
final class DeclineAssignment extends Action {

	/**
	 * What is needed.
	 *
	 * @param Assignments $assignments Finds and changes them.
	 */
	public function __construct( private readonly Assignments $assignments ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'assignments.decline_assignment',
			__( 'Decline an assignment', 'pressylo' ),
			__( 'Declines an own assignment with a reason.', 'pressylo' ),
			ActionEffect::Write,
			'access_newsroom',
			InputFields::describe(
				array(
					'assignment_id' => InputFields::id(),
					'version'       => InputFields::id(),
				) + array( 'reason' => InputFields::text( 500, 1 ) )
			),
			InputFields::describe( Assignments::get_fields() ),
			AuditGroup::Editorial
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When it belongs to somebody else.
	 */
	public function run( array $input, ActionContext $context ): array {
		$row = $this->assignments->find( $input['assignment_id'], $context->actor, array( AssignmentStatus::Offered ) );
		if ( ! Assignments::is_worker( $context->actor, $row ) ) {
			throw ActionException::permission_denied();
		}
		$changes = array(
			'status'          => AssignmentStatus::Declined->value,
			'decision_reason' => sanitize_textarea_field( $input['reason'] ),
		);
		$row     = $this->assignments->update( $row, $input['version'], $changes, $context, 'assignment_answered' );
		return $this->assignments->describe( $row, $context->actor );
	}
}
