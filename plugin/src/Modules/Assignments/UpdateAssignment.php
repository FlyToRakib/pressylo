<?php
/**
 * Changes an assignment.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Assignments;

use Pressylo\Modules\Articles\Articles;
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
 * Somebody new is asked again. The deadline of the draft follows.
 */
final class UpdateAssignment extends Action {

	/**
	 * What is needed.
	 *
	 * @param Assignments   $assignments Finds and changes them.
	 * @param Articles      $articles    Finds articles.
	 * @param ArticleWriter $writer      Moves the deadline of the draft.
	 */
	public function __construct(
		private readonly Assignments $assignments,
		private readonly Articles $articles,
		private readonly ArticleWriter $writer,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'assignments.update_assignment',
			__( 'Change an assignment', 'pressylo' ),
			__( 'Changes an open assignment. What is not sent stays as it is.', 'pressylo' ),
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
	 * @throws ActionException When it is not allowed or over.
	 */
	public function run( array $input, ActionContext $context ): array {
		$row = $this->assignments->find( $input['assignment_id'], $context->actor, array( AssignmentStatus::Offered, AssignmentStatus::Accepted ) );
		$this->assignments->check_manager( $context->actor, $row );
		$changes = $this->assignments->read( $input );
		$new     = $changes + $row;
		$this->assignments->check_manager( $context->actor, $new );
		if ( ! $new['assignee_id'] && ! $new['photographer_id'] ) {
			throw ActionException::invalid_input( array( 'assignee_id' => esc_html__( 'Please choose somebody.', 'pressylo' ) ) );
		}
		$is_new_person = $new['assignee_id'] !== $row['assignee_id'] || ( ! $new['assignee_id'] && $new['photographer_id'] !== $row['photographer_id'] );
		if ( $is_new_person ) {
			if ( $row['article_id'] ) {
				throw ActionException::invalid_input( array( 'assignee_id' => esc_html__( 'Somebody already writes this. Please cancel the assignment and make a new one.', 'pressylo' ) ) );
			}
			$changes['status'] = AssignmentStatus::Offered->value;
		}
		if ( $row['article_id'] && $new['due_at'] !== $row['due_at'] ) {
			list( $post, $article ) = $this->articles->find( $row['article_id'], $context->actor );
			$this->writer->save( $post, $article, $article['lock_version'], array(), $context->actor, false, array( 'due_at' => $new['due_at'] ) );
		}
		$row = $this->assignments->update( $row, $input['version'], $changes, $context, $is_new_person ? 'assignment_created' : 'assignment_updated' );
		return $this->assignments->describe( $row, $context->actor );
	}
}
