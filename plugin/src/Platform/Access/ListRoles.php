<?php
/**
 * Shows all roles.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Access;

use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Extension\ModuleRegistry;
use Pressylo\Extension\Permission;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * With everything the table of permissions in the app needs.
 */
final class ListRoles extends Action {

	/**
	 * What is needed.
	 *
	 * @param RoleRepository      $roles      All roles.
	 * @param ExtensionRegistries $registries All permissions.
	 * @param Policy              $policy     Decides what may be given.
	 * @param ModuleRegistry      $modules    Names of the modules.
	 */
	public function __construct(
		private readonly RoleRepository $roles,
		private readonly ExtensionRegistries $registries,
		private readonly Policy $policy,
		private readonly ModuleRegistry $modules,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		$text = array( 'type' => 'string' );
		return new ActionDefinition(
			'access.list_roles',
			__( 'Show roles', 'pressylo' ),
			__( 'Lists all roles and what each of them allows.', 'pressylo' ),
			ActionEffect::Read,
			'manage_people',
			InputFields::describe( array() ),
			InputFields::describe(
				array(
					'roles'       => array(
						'type'  => 'array',
						'items' => self::get_role_schema(),
					),
					'permissions' => InputFields::describe_list(
						array(
							'key'           => $text,
							'label'         => $text,
							'module'        => $text,
							'module_label'  => $text,
							'ignores_scope' => array( 'type' => 'boolean' ),
						)
					),
				)
			),
			is_interactive_only: true
		);
	}

	/**
	 * Schema of a role.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_role_schema(): array {
		$text = array( 'type' => 'string' );
		$flag = array( 'type' => 'boolean' );
		return InputFields::describe(
			array(
				'key'          => $text,
				'label'        => $text,
				'permissions'  => array(
					'type'  => 'array',
					'items' => $text,
				),
				'scope_type'   => $text,
				'is_custom'    => $flag,
				'version'      => array( 'type' => 'integer' ),
				'can_be_given' => $flag,
			)
		);
	}

	/**
	 * A role as the app sees it.
	 *
	 * @param Role $role         A role.
	 * @param bool $can_be_given Whether the person may give it.
	 * @return array<string, mixed>
	 */
	public static function describe_role( Role $role, bool $can_be_given ): array {
		return array(
			'key'          => $role->key,
			'label'        => $role->get_label(),
			'permissions'  => $role->permissions,
			'scope_type'   => $role->scope_type->value,
			'is_custom'    => $role->is_custom,
			'version'      => $role->version,
			'can_be_given' => $can_be_given,
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Not needed.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array {
		return array(
			'roles'       => array_values( array_map( fn( Role $role ): array => self::describe_role( $role, $this->policy->can_give_role( $context->actor, $role ) ), $this->roles->get_all() ) ),
			'permissions' => array_values(
				array_map(
					fn( Permission $permission ): array => array(
						'key'           => $permission->key,
						'label'         => $permission->label,
						'module'        => $permission->module,
						'module_label'  => ( $this->modules->get_all()[ $permission->module ] ?? null )?->get_label() ?? $permission->module,
						'ignores_scope' => $permission->ignores_scope,
					),
					$this->registries->permissions->get_all()
				)
			),
		);
	}
}
