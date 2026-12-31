<?php
/**
 * Gives somebody a story.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Assignments;

use Pressylo\Modules\Articles\Articles;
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
 * The person is asked and can say no.
 */
final class CreateAssignment extends Action {

	/**
	 * What is needed.
	 *
	 * @param Assignments $assignments Finds and changes them.
	 * @param Articles    $articles    Finds articles.
	 */
	public function __construct(
		private readonly Assignments $assignments,
		private readonly Articles $articles,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'assignments.create_assignment',
			__( 'Create an assignment', 'pressylo' ),
			__( 'Asks a reporter or photographer to cover a story, with brief, place, length, deadline and files.', 'pressylo' ),
			ActionEffect::Write,
			'manage_assignments',
			InputFields::describe( Assignments::get_input_fields() + array( 'article_id' => InputFields::id( 0 ) ), array( 'title' ) ),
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
	 * @throws ActionException When it is not allowed or nobody is chosen.
	 */
	public function run( array $input, ActionContext $context ): array {
		$values = $this->assignments->read( $input );
		$this->assignments->check_manager( $context->actor, $values );
		if ( empty( $values['assignee_id'] ) && empty( $values['photographer_id'] ) ) {
			throw ActionException::invalid_input( array( 'assignee_id' => esc_html__( 'Please choose somebody.', 'pressylo' ) ) );
		}
		if ( $input['article_id'] ) {
			$values['article_id'] = $this->articles->find( $input['article_id'], $context->actor )[0]->ID;
		}
		$is_own = Assignments::is_worker(
			$context->actor,
			$values + array(
				'assignee_id'     => 0,
				'photographer_id' => 0,
			)
		);
		if ( ( $values['photographer_id'] ?? 0 ) === $context->actor->user_id ) {
			$values['photographer_answer'] = AssignmentStatus::Accepted->value;
		}
		$row = $this->assignments->create( $values, $is_own ? AssignmentStatus::Accepted : AssignmentStatus::Offered, $context->actor );
		if ( $is_own ) {
			$row = $this->assignments->update( $row, $row['lock_version'], array( 'article_id' => $this->assignments->create_draft( $row ) ), $context );
		} else {
			$context->record_change( RecordChange::create( 'assignment', $row['id'], $row['title'], array(), $row ) );
		}
		Assignments::tell( 'assignment_created', $row, $context );
		return $this->assignments->describe( $row, $context->actor );
	}
}
