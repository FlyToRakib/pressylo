<?php
/**
 * Deletes a role of the newspaper's own.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Access;

use use Pressylo\Platform\Actions\ActionContext;;
use use Pressylo\Platform\Actions\ActionDefinition;;
use use Pressylo\Platform\Actions\ActionEffect;;
use use Pressylo\Platform\Actions\ActionException;;
use use Pressylo\Platform\Actions\InputFields;;
use use Pressylo\Platform\Audit\RecordChange;;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * People who still have it get another role in the same moment.
 */
final class DeleteRole extends RoleAction {

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return self::describe(
			'access.delete_role',
			__( 'Delete a role', 'pressylo' ),
			__( 'Deletes a role that the newspaper has made. People who have it get the chosen other role.', 'pressylo' ),
			array(
				'role'        => InputFields::text( 60, 1 ),
				'replacement' => InputFields::text( 60 ),
			),
			array( 'role' ),
			InputFields::describe( array( 'changed_people' => array( 'type' => 'integer' ) ) ),
			ActionEffect::Destructive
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
		$role = $this->find( $input['role'], $context->actor );
		if ( ! $role->is_custom ) {
			throw new ActionException( 'fixed_role', esc_html__( 'Only roles that you have made can be deleted.', 'pressylo' ), 409 );
		}
		$people = $this->assignments->find_users( $role->key );
		$new    = $people ? $this->find_replacement( $input['replacement'], $role, $context->actor ) : null;
		foreach ( $new ? $people : array() as $user ) {
			$roles = array();
			foreach ( $this->assignments->get_for( $user ) as $assignment ) {
				if ( $assignment->role_key !== $role->key ) {
					$roles[ $assignment->role_key ] = $assignment;
				}
			}
			$old = array_values( array_filter( $this->assignments->get_for( $user ), static fn( RoleAssignment $assignment ): bool => $assignment->role_key === $role->key ) )[0] ?? null;
			// The same limit and the same end as before, so nobody gets more by accident.
			$roles[ $new->key ] ??= new RoleAssignment( $new->key, $old->scope_type ?? $new->scope_type, $old->scope_ids ?? array(), $old?->ends_at );
			$this->assignments->save( $user, array_values( $roles ) );
			$context->record_change( RecordChange::create( 'user', $user->ID, $user->display_name, array( 'role' => $role->key ), array( 'role' => $new->key ) ) );
			$context->raise_event( 'account_role_changed', array( 'user_id' => $user->ID ) );
		}
		$this->roles->delete( $role->key );
		$context->record_change( RecordChange::create( 'role', 0, $role->get_label(), self::describe_for_log( $role ), array() ) );
		return array( 'changed_people' => count( $people ) );
	}

	/**
	 * The role that people get instead.
	 *
	 * @param string $key     Its name.
	 * @param Role   $deleted The role that goes.
	 * @param Actor  $actor   Who is asking.
	 * @throws ActionException When it cannot be chosen.
	 */
	private function find_replacement( string $key, Role $deleted, Actor $actor ): Role {
		$role = $this->roles->find( $key );
		if ( ! $role || $role->key === $deleted->key ) {
			throw ActionException::invalid_input( array( 'replacement' => esc_html__( 'Some people still have this role. Please choose another one for them.', 'pressylo' ) ) );
		}
		if ( ! $this->policy->can_give_role( $actor, $role ) ) {
			throw new ActionException( 'role_has_more_rights', esc_html__( 'You can only give roles whose rights you have yourself.', 'pressylo' ), 403 );
		}
		return $role;
	}
}
