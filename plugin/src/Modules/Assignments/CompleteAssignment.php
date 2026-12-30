<?php
/**
 * Says that an assignment is done.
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
 * With an article this happens by itself when it is published.
 */
final class CompleteAssignment extends Action {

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
			'assignments.complete_assignment',
			__( 'Finish an assignment', 'pressylo' ),
			__( 'Marks an accepted assignment as done.', 'pressylo' ),
			ActionEffect::Write,
			'access_newsroom',
			InputFields::describe(
				array(
					'assignment_id' => InputFields::id(),
					'version'       => InputFields::id(),
				)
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
	 * @throws ActionException When it is not allowed.
	 */
	public function run( array $input, ActionContext $context ): array {
		$row = $this->assignments->find( $input['assignment_id'], $context->actor, array( AssignmentStatus::Accepted ) );
		if ( ! Assignments::is_worker( $context->actor, $row ) ) {
			$this->assignments->check_manager( $context->actor, $row );
		}
		$row = $this->assignments->update( $row, $input['version'], array( 'status' => AssignmentStatus::Completed->value ), $context, 'assignment_completed' );
		return $this->assignments->describe( $row, $context->actor );
	}
}
