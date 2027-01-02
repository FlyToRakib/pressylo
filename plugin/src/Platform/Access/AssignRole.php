<?php
/**
 * Chooses the roles of a person.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Access;

use Pressylo\Platform\Accounts\StaffAccounts;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The list that is sent replaces all roles of the person, with their limits
 * and ends. An empty list takes every role away.
 */
final class AssignRole extends Action {

	/**
	 * What is needed.
	 *
	 * @param StaffAccounts            $accounts    Rules for accounts.
	 * @param RoleRepository           $roles       Waits for others who change roles.
	 * @param RoleAssignmentRepository $assignments Who has which role.
	 */
	public function __construct(
		private readonly StaffAccounts $accounts,
		private readonly RoleRepository $roles,
		private readonly RoleAssignmentRepository $assignments,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'access.assign_role',
			__( 'Choose the roles of a person', 'pressylo' ),
			__( 'Replaces all roles of a person, with sections or desks and an end date.', 'pressylo' ),
			ActionEffect::Write,
			'manage_people',
			InputFields::describe(
				array(
					'user_id' => InputFields::id(),
					'roles'   => StaffAccounts::describe_roles_input(),
				)
			),
			StaffAccounts::get_schema(),
			AuditGroup::Administration,
			needs_step_up: true,
			is_interactive_only: true
		);
	}

	/**
	 * Two Owners cannot remove each other at the same moment.
	 */
	public function lock(): void {
		$this->roles->lock();
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array {
		$user = $this->accounts->find( $input['user_id'], $context->actor );
		if ( ! Policy::is_administrator( $user ) ) {
			StaffAccounts::check_not_own( $user, $context->actor );
		}
		$before   = $this->assignments->get_for( $user );
		$after    = $this->accounts->read_roles( $input['roles'], $context->actor );
		$is_owner = static fn( RoleAssignment $assignment ): bool => DefaultRoles::OWNER === $assignment->role_key && null === $assignment->ends_at;
		if ( ! array_filter( $after, $is_owner ) ) {
			$this->accounts->check_not_last_owner( $user );
		}
		$this->assignments->save( $user, $after );
		$change = RecordChange::create( 'user', $user->ID, $user->display_name, array( 'roles' => StaffAccounts::describe_roles( $before ) ), array( 'roles' => StaffAccounts::describe_roles( $after ) ) );
		if ( $change->changes ) {
			$context->record_change( $change );
			$context->raise_event( 'role_changed', array( 'user_id' => $user->ID ) );
		}
		return $this->accounts->describe( $user );
	}
}
