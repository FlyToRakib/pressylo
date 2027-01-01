<?php
/**
 * Stops an account at once.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Accounts;

use Pressylo\Platform\Access\Policy;
use Pressylo\Platform\Access\RoleRepository;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\RecordChange;
use Pressylo\Platform\Auth\UserSessionRepository;
use Pressylo\Platform\Data\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * All sessions and passwords for programs end. Articles and bylines stay.
 */
final class SuspendStaffAccount extends StaffAction {

	/**
	 * What is needed.
	 *
	 * @param StaffAccounts         $accounts Rules for accounts.
	 * @param RoleRepository        $roles    Waits for others who change roles.
	 * @param UserSessionRepository $sessions Ends sessions.
	 * @param Database              $database Transactions.
	 */
	public function __construct(
		private readonly StaffAccounts $accounts,
		private readonly RoleRepository $roles,
		private readonly UserSessionRepository $sessions,
		private readonly Database $database,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return self::describe(
			'accounts.suspend_staff_account',
			__( 'Suspend a person', 'pressylo' ),
			__( 'Signs the person out everywhere and refuses every new sign-in. Articles stay.', 'pressylo' ),
			array(
				'user_id' => InputFields::id(),
				'reason'  => InputFields::text( 500 ),
			),
			array( 'user_id' ),
			needs_step_up: true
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
	 * @throws ActionException When this account cannot be suspended.
	 */
	public function run( array $input, ActionContext $context ): array {
		$user = $this->accounts->find( $input['user_id'], $context->actor );
		StaffAccounts::check_not_own( $user, $context->actor );
		if ( Policy::is_administrator( $user ) ) {
			throw new ActionException( 'wordpress_administrator', esc_html__( 'This is an administrator of WordPress. Please take that role away in WordPress first.', 'pressylo' ), 409 );
		}
		$this->accounts->check_not_last_owner( $user );
		$this->database->after_rollback( static fn() => clean_user_cache( $user->ID ) );
		$before = AccountStatus::get( $user->ID );
		AccountStatus::Suspended->save( $user->ID );
		$this->sessions->end_all_with_programs( $user->ID );
		if ( AccountStatus::Active === $before ) {
			$context->record_change( RecordChange::create( 'user', $user->ID, $user->display_name, array( 'status' => $before->value ), array( 'status' => AccountStatus::Suspended->value ), $input['reason'] ) );
			$context->raise_event( 'account_suspended', array( 'user_id' => $user->ID ) );
		}
		return $this->accounts->describe( $user );
	}
}
