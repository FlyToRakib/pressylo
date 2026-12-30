<?php
/**
 * Says no to a story.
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
 * With a reason. Whoever sent it can also take it back this way.
 */
final class DeclinePitch extends Action {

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
			'assignments.decline_pitch',
			__( 'Decline a pitch', 'pressylo' ),
			__( 'Declines a pitch with a reason, or takes back an own one.', 'pressylo' ),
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
	 * @throws ActionException When it is not allowed or decided.
	 */
	public function run( array $input, ActionContext $context ): array {
		$row = $this->assignments->find( $input['assignment_id'], $context->actor, array( AssignmentStatus::Pitched ) );
		if ( $row['created_by'] !== $context->actor->user_id ) {
			$this->assignments->check_manager( $context->actor, $row );
		}
		$changes = array(
			'status'          => AssignmentStatus::Refused->value,
			'decision_reason' => sanitize_textarea_field( $input['reason'] ),
		);
		$row     = $this->assignments->update( $row, $input['version'], $changes, $context, 'pitch_decided' );
		return $this->assignments->describe( $row, $context->actor );
	}
}
