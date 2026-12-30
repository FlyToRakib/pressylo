<?php
/**
 * Makes a role of the newspaper's own.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Access;

use use Pressylo\Platform\Actions\ActionContext;;
use use Pressylo\Platform\Actions\ActionDefinition;;
use use Pressylo\Platform\Actions\ActionException;;
use use Pressylo\Platform\Actions\InputFields;;
use use Pressylo\Platform\Audit\RecordChange;;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Copying a role is the same: the app sends the permissions of the first one.
 */
final class CreateRole extends RoleAction {

	private const MOST_ROLES = 50;

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return self::describe(
			'access.create_role',
			__( 'Create a role', 'pressylo' ),
			__( 'Makes a new role with chosen permissions.', 'pressylo' ),
			array(
				'label'       => InputFields::text( 60, 1 ),
				'permissions' => self::describe_permissions(),
				'scope_type'  => self::describe_scope_type(),
			),
			array( 'label', 'permissions', 'scope_type' ),
			ListRoles::get_role_schema()
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When there are too many roles.
	 */
	public function run( array $input, ActionContext $context ): array {
		$permissions = $this->read_permissions( $input['permissions'], $context->actor );
		$this->roles->lock();
		$roles = $this->roles->get_all();
		if ( count( $roles ) >= self::MOST_ROLES ) {
			throw new ActionException( 'too_many_roles', esc_html__( 'There are too many roles already. Please delete one first.', 'pressylo' ), 409 );
		}
		$label = sanitize_text_field( $input['label'] );
		$role  = new Role( self::create_key( $label, $roles ), $label, $permissions, ScopeType::from( $input['scope_type'] ), true );
		$this->roles->save( $role, 0 );
		$context->record_change( RecordChange::create( 'role', 0, $label, array(), self::describe_for_log( $role ) ) );
		return ListRoles::describe_role( $this->roles->find( $role->key ) ?? $role, true );
	}

	/**
	 * A free name for code, e.g. "custom_night_editor". For a name without
	 * Latin letters it is random.
	 *
	 * @param string              $label Name that people see.
	 * @param array<string, Role> $roles All roles.
	 */
	private static function create_key( string $label, array $roles ): string {
		$name = trim( (string) preg_replace( '/[^a-z0-9]+/', '_', strtolower( remove_accents( $label ) ) ), '_' );
		$name = 'custom_' . ( strlen( $name ) < 2 ? bin2hex( random_bytes( 4 ) ) : substr( $name, 0, 30 ) );
		$key  = $name;
		for ( $number = 2; isset( $roles[ $key ] ); $number++ ) {
			$key = "{$name}_{$number}";
		}
		return $key;
	}
}
