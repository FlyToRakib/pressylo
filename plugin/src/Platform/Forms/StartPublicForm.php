<?php
/**
 * Action: begin to fill in a public form.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Forms;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A page from a cache cannot hold a fresh token, so it is asked for here.
 */
final class StartPublicForm extends Action {

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'platform.start_public_form',
			__( 'Begin a public form', 'pressylo' ),
			__( 'Gives the token that a public form needs. Used by the forms on the website.', 'pressylo' ),
			ActionEffect::Read,
			'',
			InputFields::describe( array( 'form' => InputFields::text( 40, 1 ) ) ),
			InputFields::describe( array( 'form_token' => array( 'type' => 'string' ) ) ),
			is_public: true,
			calls_per_minute: 60
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- It is the same for everybody.
		return array( 'form_token' => PublicForms::create_token( $input['form'] ) );
	}
}
