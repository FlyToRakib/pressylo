<?php
/**
 * Lists pitches or assignments.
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
use Pressylo\Platform\Data\ListQuery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Those that the person sees.
 */
final class ListAssignments extends Action {

	/**
	 * What is needed.
	 *
	 * @param Assignments          $assignments Finds and changes them.
	 * @param AssignmentRepository $rows        Rows of the table.
	 */
	public function __construct(
		private readonly Assignments $assignments,
		private readonly AssignmentRepository $rows,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'assignments.list_assignments',
			__( 'Show assignments and pitches', 'pressylo' ),
			__( 'Lists assignments, or pitches of reporters, with filters.', 'pressylo' ),
			ActionEffect::Read,
			'access_newsroom',
			InputFields::describe(
				array_diff_key(
					ListQuery::get_schema_fields(
						array(
							'assignment_id' => InputFields::id(),
							'kind'          => InputFields::choice( array( 'pitch', 'assignment' ) ),
							'state'         => InputFields::choice( array( 'open', 'closed' ) ),
							'section_id'    => InputFields::id(),
							'desk_id'       => InputFields::id(),
							'assignee_id'   => InputFields::id(),
							'article_id'    => InputFields::id(),
							'is_own'        => array( 'type' => 'boolean' ),
						)
					),
					array( 'fields' => true )
				),
				array()
			),
			InputFields::describe_page( Assignments::get_fields() )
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
		$filter   = $input['filter'];
		$is_pitch = 'pitch' === ( $filter['kind'] ?? 'assignment' );
		$state    = $filter['state'] ?? '';
		$is_one   = isset( $filter['assignment_id'] );
		// One that is known is found, whatever has become of it.
		$statuses = array_filter(
			AssignmentStatus::cases(),
			static fn( AssignmentStatus $status ): bool => $is_one || ( in_array( $status, AssignmentStatus::PITCHES, true ) === $is_pitch
				&& ( '' === $state || ( 'open' === $state ) === ( $status->is_open() || AssignmentStatus::Pitched === $status ) ) )
		);
		$is_own   = ! empty( $filter['is_own'] );

		$input['filter'] = array_diff_key( $filter, array_flip( array( 'kind', 'state', 'is_own' ) ) ) + array( 'status' => array_values( array_column( $statuses, 'value' ) ) );
		if ( $is_own ) {
			$input['filter'][ $is_pitch ? 'created_by' : 'answered_by' ] = $context->actor->user_id;
		}
		$page = $this->rows->list( $this->assignments->get_visible_scope( $context->actor ), ListQuery::from_input( $input ) );
		return array( 'items' => $this->assignments->describe_all( $page->rows, $context->actor ) ) + $page->to_output( static fn( array $row ): array => $row );
	}
}
