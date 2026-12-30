<?php
/**
 * Suggests a story.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Assignments;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * An idea of a reporter. An editor decides.
 */
final class SubmitPitch extends Action {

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
			'assignments.submit_pitch',
			__( 'Suggest a story', 'pressylo' ),
			__( 'Sends a story idea with its section and reason to the editors.', 'pressylo' ),
			ActionEffect::Write,
			'submit_pitches',
			InputFields::describe( array_intersect_key( Assignments::get_input_fields(), array_flip( array( 'title', 'brief', 'section_id', 'due_at', 'place_name', 'length_words', 'attachment_ids' ) ) ), array( 'title' ) ),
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
	 */
	public function run( array $input, ActionContext $context ): array {
		$row = $this->assignments->create( array( 'assignee_id' => $context->actor->user_id ) + $this->assignments->read( $input ), AssignmentStatus::Pitched, $context->actor );
		$context->record_change( RecordChange::create( 'assignment', $row['id'], $row['title'], array(), $row ) );
		Assignments::tell( 'pitch_submitted', $row, $context );
		return $this->assignments->describe( $row, $context->actor );
	}
}
