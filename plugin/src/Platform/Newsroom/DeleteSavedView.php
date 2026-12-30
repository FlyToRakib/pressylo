<?php
/**
 * Deletes a saved view.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Newsroom;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Everybody deletes their own views. The records in the list stay.
 */
final class DeleteSavedView extends Action {

	/**
	 * What is needed.
	 *
	 * @param SavedViewRepository $views Saved views.
	 */
	public function __construct( private readonly SavedViewRepository $views ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		$fields = array( 'id' => InputFields::id() );
		return new ActionDefinition(
			'platform.delete_saved_view',
			__( 'Delete a saved view', 'pressylo' ),
			__( 'Removes a view of your own. The records in the list stay.', 'pressylo' ),
			ActionEffect::Write,
			'access_newsroom',
			InputFields::describe( $fields ),
			InputFields::describe( $fields ),
			is_audited: false,
			is_interactive_only: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   The view.
	 * @param ActionContext        $context Who is asking.
	 * @return array{id: int}
	 * @throws ActionException When it is not theirs.
	 */
	public function run( array $input, ActionContext $context ): array {
		if ( ! $this->views->delete_own( $input['id'], $context->actor->user_id ) ) {
			throw ActionException::not_found();
		}
		return array( 'id' => $input['id'] );
	}
}
