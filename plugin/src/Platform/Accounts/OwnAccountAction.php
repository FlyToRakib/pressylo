<?php
/**
 * Base of all actions for the own account.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Accounts;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use WP_User;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only for a person who is signed in, and only for that person.
 */
abstract class OwnAccountAction extends Action {

	/**
	 * A definition.
	 *
	 * @param string                              $name                      Its name.
	 * @param string                              $label                     Name that people see.
	 * @param string                              $description               What it does.
	 * @param ActionEffect                        $effect                    What it does to data.
	 * @param array<string, array<string, mixed>> $fields                    Input. Fields without a standard value are needed.
	 * @param array<string, array<string, mixed>> $output                    Fields of the answer.
	 * @param bool                                $needs_step_up             The person must confirm who they are.
	 * @param bool                                $works_without_second_step Also for somebody who still has to set up the second step.
	 * @param int                                 $calls_per_minute          Limit, 0 for none.
	 * @param bool                                $saves_itself              Runs outside of a transaction, so a wrong try stays counted.
	 */
	protected static function describe( string $name, string $label, string $description, ActionEffect $effect, array $fields, array $output, bool $needs_step_up = false, bool $works_without_second_step = false, int $calls_per_minute = 0, bool $saves_itself = false ): ActionDefinition {
		return new ActionDefinition(
			$name,
			$label,
			$description,
			$effect,
			'',
			InputFields::describe( $fields ),
			InputFields::describe( $output ),
			ActionEffect::Read === $effect ? null : AuditGroup::Security,
			needs_step_up: $needs_step_up,
			is_interactive_only: true,
			is_about_own_account: true,
			calls_per_minute: $calls_per_minute,
			saves_itself: $saves_itself,
			works_without_second_step: $works_without_second_step
		);
	}

	/**
	 * The person.
	 *
	 * @param ActionContext $context Who is asking.
	 * @throws ActionException When nobody is signed in.
	 */
	protected static function get_user( ActionContext $context ): WP_User {
		$user = get_userdata( $context->actor->user_id );
		return $user ? $user : throw ActionException::permission_denied();
	}
}
