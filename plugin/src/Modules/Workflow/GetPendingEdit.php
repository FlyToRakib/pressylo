<?php
/**
 * Shows a suggested change.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Workflow;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * With the text as it is now.
 */
final class GetPendingEdit extends Action {

	/**
	 * What is needed.
	 *
	 * @param PendingEdits $pending_edits Finds suggestions.
	 */
	public function __construct( private readonly PendingEdits $pending_edits ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'workflow.get_pending_edit',
			__( 'Show a suggested change', 'pressylo' ),
			__( 'Shows a suggested change of a published article beside the present text.', 'pressylo' ),
			ActionEffect::Read,
			'access_newsroom',
			InputFields::describe( array( 'pending_edit_id' => InputFields::id() ) ),
			PendingEdits::get_schema()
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
		return $this->pending_edits->describe( $input['pending_edit_id'], $context->actor );
	}
}
