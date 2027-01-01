<?php
/**
 * Says yes to a story.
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
 * It becomes an assignment. If somebody else shall write it, that person is asked first.
 */
final class AcceptPitch extends Action {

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
			'assignments.accept_pitch',
			__( 'Accept a pitch', 'pressylo' ),
			__( 'Turns a pitch into an assignment and makes the draft. Details can be changed at the same time.', 'pressylo' ),
			ActionEffect::Write,
			'manage_assignments',
			InputFields::describe(
				array(
					'assignment_id' => InputFields::id(),
					'version'       => InputFields::id(),
				) + Assignments::get_input_fields(),
				array( 'assignment_id', 'version' )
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
		$this->assignments->check_manager( $context->actor, $row );
		$changes = $this->assignments->read( $input );
		$new     = $changes + $row;
		$this->assignments->check_manager( $context->actor, $new );
		// Whoever had the idea has already said yes.
		$is_ready = $new['assignee_id'] === $row['created_by'] || Assignments::is_worker( $context->actor, $new );
		$changes += array( 'status' => $is_ready ? AssignmentStatus::Accepted->value : AssignmentStatus::Offered->value );
		if ( $is_ready ) {
			$changes['article_id'] = $this->assignments->create_draft( $new );
		}
		if ( $new['photographer_id'] === $context->actor->user_id ) {
			$changes['photographer_answer'] = AssignmentStatus::Accepted->value;
		}
		$row = $this->assignments->update( $row, $input['version'], $changes, $context, 'pitch_decided' );
		if ( Assignments::find_waiting_people( $row ) ) {
			Assignments::tell( 'assignment_created', $row, $context );
		}
		return $this->assignments->describe( $row, $context->actor );
	}
}
