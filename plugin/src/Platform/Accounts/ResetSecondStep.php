<?php
/**
 * Removes the second step of somebody who has lost the phone.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Accounts;

use use Pressylo\Platform\Actions\ActionContext;;
use use Pressylo\Platform\Actions\ActionDefinition;;
use use Pressylo\Platform\Actions\InputFields;;
use use Pressylo\Platform\Audit\RecordChange;;
use use Pressylo\Platform\Auth\PasskeyRepository;;
use use Pressylo\Platform\Auth\TwoFactorMethodRepository;;
use use Pressylo\Platform\Auth\UserSessionRepository;;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The person signs in with the password and sets up a new one. All sessions
 * end, because the lost device may still be signed in.
 */
final class ResetSecondStep extends StaffAction {

	/**
	 * What is needed.
	 *
	 * @param StaffAccounts             $accounts Rules for accounts.
	 * @param TwoFactorMethodRepository $methods  Second steps of all users.
	 * @param PasskeyRepository         $passkeys Passkeys of all users.
	 * @param UserSessionRepository     $sessions Ends sessions.
	 */
	public function __construct(
		private readonly StaffAccounts $accounts,
		private readonly TwoFactorMethodRepository $methods,
		private readonly PasskeyRepository $passkeys,
		private readonly UserSessionRepository $sessions,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return self::describe(
			'accounts.reset_second_step',
			__( 'Reset the second step', 'pressylo' ),
			__( 'Removes second step and passkeys of a person, for example after losing the phone.', 'pressylo' ),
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
		$user = $this->accounts->find( $input['user_id'], $context->actor );
		StaffAccounts::check_not_own( $user, $context->actor );
		$this->methods->delete( $user->ID );
		$this->passkeys->delete( $user->ID );
		$this->sessions->end_all( $user->ID );
		$context->record_change( RecordChange::create( 'user', $user->ID, $user->display_name, array( 'second_step' => 'set' ), array( 'second_step' => 'removed' ) ) );
		$context->raise_event(
			'account_security_changed',
			array(
				'user_id' => $user->ID,
				'change'  => 'second_step_reset',
			)
		);
		return $this->accounts->describe( $user );
	}
}
