<?php
/**
 * Lets a suspended person work again.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Accounts;

use use Pressylo\Platform\Actions\ActionContext;;
use use Pressylo\Platform\Actions\ActionDefinition;;
use use Pressylo\Platform\Actions\InputFields;;
use use Pressylo\Platform\Audit\RecordChange;;
use use Pressylo\Platform\Data\Database;;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Password, second step and roles are as before.
 */
final class ReactivateStaffAccount extends StaffAction {

	/**
	 * What is needed.
	 *
	 * @param StaffAccounts $accounts Rules for accounts.
	 * @param Database      $database Transactions.
	 */
	public function __construct(
		private readonly StaffAccounts $accounts,
		private readonly Database $database,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return self::describe(
			'accounts.reactivate_staff_account',
			__( 'Activate a person again', 'pressylo' ),
			__( 'The person can sign in again and has the same roles as before.', 'pressylo' ),
			array( 'user_id' => InputFields::id() ),
			array( 'user_id' ),
			needs_step_up: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array {
		$user   = $this->accounts->find( $input['user_id'], $context->actor );
		$before = AccountStatus::get( $user->ID );
		if ( AccountStatus::Suspended === $before ) {
			$this->database->after_rollback( static fn() => clean_user_cache( $user->ID ) );
			AccountStatus::Active->save( $user->ID );
			$context->record_change( RecordChange::create( 'user', $user->ID, $user->display_name, array( 'status' => $before->value ), array( 'status' => AccountStatus::Active->value ) ) );
		}
		return $this->accounts->describe( $user );
	}
}
