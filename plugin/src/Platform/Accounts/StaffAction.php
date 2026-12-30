<?php
/**
 * Base of all actions for accounts of the staff.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Accounts;

use use Pressylo\Platform\Actions\Action;;
use use Pressylo\Platform\Actions\ActionDefinition;;
use use Pressylo\Platform\Actions\ActionEffect;;
use use Pressylo\Platform\Actions\InputFields;;
use use Pressylo\Platform\Audit\AuditGroup;;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only for a person in the Newsroom, never for keys, AI or automations.
 */
abstract class StaffAction extends Action {

	/**
	 * A definition.
	 *
	 * @param string                              $name          Its name.
	 * @param string                              $label         Name that people see.
	 * @param string                              $description   What it does.
	 * @param array<string, array<string, mixed>> $fields        Input.
	 * @param list<string>                        $needed        Fields that are needed.
	 * @param ActionEffect                        $effect        What it does to data.
	 * @param bool                                $needs_step_up The person must confirm who they are.
	 */
	protected static function describe( string $name, string $label, string $description, array $fields, array $needed, ActionEffect $effect = ActionEffect::Write, bool $needs_step_up = false ): ActionDefinition {
		return new ActionDefinition(
			$name,
			$label,
			$description,
			$effect,
			'manage_people',
			InputFields::describe( $fields, $needed ),
			StaffAccounts::get_schema(),
			AuditGroup::Administration,
			needs_step_up: $needs_step_up,
			is_interactive_only: true
		);
	}
}
