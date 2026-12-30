<?php
/**
 * Base of all actions that change roles.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Access;

use use Pressylo\Extension\ExtensionRegistries;;
use use Pressylo\Platform\Actions\Action;;
use use Pressylo\Platform\Actions\ActionDefinition;;
use use Pressylo\Platform\Actions\ActionEffect;;
use use Pressylo\Platform\Actions\ActionException;;
use use Pressylo\Platform\Actions\InputFields;;
use use Pressylo\Platform\Audit\AuditGroup;;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The rules that keep somebody from giving more than the own rights.
 */
abstract class RoleAction extends Action {

	/**
	 * What is needed.
	 *
	 * @param RoleRepository           $roles       All roles.
	 * @param RoleAssignmentRepository $assignments Who has which role.
	 * @param Policy                   $policy      Who may give what.
	 * @param ExtensionRegistries      $registries  All permissions.
	 */
	public function __construct(
		protected readonly RoleRepository $roles,
		protected readonly RoleAssignmentRepository $assignments,
		protected readonly Policy $policy,
		protected readonly ExtensionRegistries $registries,
	) {
	}

	/**
	 * A definition. Every change of a role needs a second look at the person.
	 *
	 * @param string                              $name        Its name.
	 * @param string                              $label       Name that people see.
	 * @param string                              $description What it does.
	 * @param array<string, array<string, mixed>> $fields      Input.
	 * @param list<string>                        $needed      Fields that are needed.
	 * @param array<string, mixed>                $output      Schema of the answer.
	 * @param ActionEffect                        $effect      What it does to data.
	 */
	protected static function describe( string $name, string $label, string $description, array $fields, array $needed, array $output, ActionEffect $effect = ActionEffect::Write ): ActionDefinition {
		return new ActionDefinition(
			$name,
			$label,
			$description,
			$effect,
			'manage_roles',
			InputFields::describe( $fields, $needed ),
			$output,
			AuditGroup::Administration,
			needs_step_up: true,
			is_interactive_only: true
		);
	}

	/**
	 * Schema of chosen permissions.
	 *
	 * @return array<string, mixed>
	 */
	protected static function describe_permissions(): array {
		return array(
			'type'     => 'array',
			'items'    => InputFields::text( 60, 1 ),
			'maxItems' => 200,
		);
	}

	/**
	 * Schema of a kind of limit.
	 *
	 * @return array<string, mixed>
	 */
	protected static function describe_scope_type(): array {
		return InputFields::choice( array_column( ScopeType::cases(), 'value' ) );
	}

	/**
	 * Checks chosen permissions.
	 *
	 * @param list<string> $wanted From the input.
	 * @param Actor        $actor  Who gives them.
	 * @return list<string>
	 * @throws ActionException When one does not exist or is not the person's own.
	 */
	protected function read_permissions( array $wanted, Actor $actor ): array {
		$wanted = array_values( array_unique( $wanted ) );
		if ( array_diff( $wanted, array_keys( $this->registries->permissions->get_all() ) ) ) {
			throw ActionException::invalid_input( array( 'permissions' => esc_html__( 'One of these permissions does not exist.', 'pressylo' ) ) );
		}
		if ( ! $this->policy->can_give_permissions( $actor, $wanted ) ) {
			throw new ActionException( 'role_has_more_rights', esc_html__( 'You can only give rights that you have yourself.', 'pressylo' ), 403 );
		}
		return $wanted;
	}

	/**
	 * A role that the person may change.
	 *
	 * @param string $key   Its name.
	 * @param Actor  $actor Who is asking.
	 * @throws ActionException When there is none, or it has more rights, or it is the own one.
	 */
	protected function find( string $key, Actor $actor ): Role {
		$role = $this->roles->find( $key ) ?? throw ActionException::not_found();
		if ( DefaultRoles::OWNER === $key || DefaultRoles::READER === $key ) {
			throw new ActionException( 'fixed_role', esc_html__( 'This role cannot be changed.', 'pressylo' ), 409 );
		}
		if ( ! $this->policy->can_give_role( $actor, $role ) ) {
			throw new ActionException( 'role_has_more_rights', esc_html__( 'This role has more rights than yours, so you cannot change it.', 'pressylo' ), 403 );
		}
		$user = get_userdata( $actor->user_id );
		if ( $user && in_array( $role->get_wordpress_name(), $user->roles, true ) ) {
			throw new ActionException( 'own_role', esc_html__( 'You cannot change your own role. Please ask somebody else.', 'pressylo' ), 409 );
		}
		return $role;
	}

	/**
	 * What the audit log keeps of a role.
	 *
	 * @param Role $role A role.
	 * @return array<string, string>
	 */
	protected static function describe_for_log( Role $role ): array {
		$permissions = $role->permissions;
		sort( $permissions );
		return array(
			'label'       => $role->get_label(),
			'permissions' => implode( ', ', $permissions ),
			'scope_type'  => $role->scope_type->value,
		);
	}
}
