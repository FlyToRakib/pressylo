<?php
/**
 * Changes what a role allows.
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
 * It counts at once for everybody who has the role.
 */
final class UpdateRole extends RoleAction {

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return self::describe(
			'access.update_role',
			__( 'Change a role', 'pressylo' ),
			__( 'Changes name, permissions or limit of a role. What is not sent stays as it is.', 'pressylo' ),
			array(
				'role'        => InputFields::text( 60, 1 ),
				'label'       => InputFields::text( 60, 1 ),
				'permissions' => self::describe_permissions(),
				'scope_type'  => self::describe_scope_type(),
				'version'     => array(
					'type'    => 'integer',
					'minimum' => 0,
				),
			),
			array( 'role', 'version' ),
			ListRoles::get_role_schema()
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When it is not possible.
	 */
	public function run( array $input, ActionContext $context ): array {
		$this->roles->lock();
		$before = $this->find( $input['role'], $context->actor );
		$label  = isset( $input['label'] ) ? sanitize_text_field( $input['label'] ) : $before->label;
		$known  = array_keys( $this->registries->permissions->get_all() );
		$role   = new Role(
			$before->key,
			$label === $before->get_label() ? $before->label : $label,
			// Permissions of modules that are switched off are not shown, so they stay.
			isset( $input['permissions'] ) ? array( ...$this->read_permissions( $input['permissions'], $context->actor ), ...array_values( array_diff( $before->permissions, $known ) ) ) : $before->permissions,
			isset( $input['scope_type'] ) ? ScopeType::from( $input['scope_type'] ) : $before->scope_type,
			$before->is_custom
		);
		$this->roles->save( $role, $input['version'] );
		$change = RecordChange::create( 'role', 0, $role->get_label(), self::describe_for_log( $before ), self::describe_for_log( $role ) );
		if ( $change->changes ) {
			$context->record_change( $change );
		}
		return ListRoles::describe_role( $this->roles->find( $role->key ) ?? $role, true );
	}
}
