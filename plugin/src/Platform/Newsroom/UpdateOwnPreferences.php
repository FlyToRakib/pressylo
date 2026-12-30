<?php
/**
 * Changes how the Newsroom looks for one person.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Newsroom;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Light or dark, the sidebar and the columns of lists.
 */
final class UpdateOwnPreferences extends Action {

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		$fields = UserPreferences::get_fields();
		return new ActionDefinition(
			'platform.update_own_preferences',
			__( 'Change how the Newsroom looks', 'pressylo' ),
			__( 'Changes light or dark, sidebar and columns for the person themself.', 'pressylo' ),
			ActionEffect::Write,
			'',
			array( 'minProperties' => 1 ) + InputFields::describe( $fields, array() ),
			InputFields::describe( $fields ),
			is_audited: false,
			is_interactive_only: true,
			is_about_own_account: true,
			works_without_second_step: true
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
		UserPreferences::save( $context->actor->user_id, $input );
		return UserPreferences::get( $context->actor->user_id );
	}
}
