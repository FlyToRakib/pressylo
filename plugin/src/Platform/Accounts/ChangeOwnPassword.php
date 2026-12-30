<?php
/**
 * Changes the own password.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Accounts;

use use Pressylo\Platform\Actions\ActionContext;;
use use Pressylo\Platform\Actions\ActionDefinition;;
use use Pressylo\Platform\Actions\ActionEffect;;
use use Pressylo\Platform\Actions\InputFields;;
use use Pressylo\Platform\Audit\RecordChange;;
use use Pressylo\Platform\Auth\PasswordRules;;
use use Pressylo\Platform\Auth\UserSession;;
use use Pressylo\Platform\Auth\UserSessionRepository;;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * All other browsers are signed out.
 */
final class ChangeOwnPassword extends OwnAccountAction {

	/**
	 * What is needed.
	 *
	 * @param PasswordRules         $rules    Good enough passwords.
	 * @param UserSessionRepository $sessions Signed-in browsers.
	 */
	public function __construct(
		private readonly PasswordRules $rules,
		private readonly UserSessionRepository $sessions,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return self::describe(
			'accounts.change_own_password',
			__( 'Change my password', 'pressylo' ),
			__( 'Saves a new password and signs all other devices out.', 'pressylo' ),
			ActionEffect::Write,
			array(
				'password' => InputFields::text( 4096, 1 ),
			),
			array(
				'is_changed' => array( 'type' => 'boolean' ),
			),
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
		$user = self::get_user( $context );
		$this->rules->check( $input['password'], $user );
		wp_set_password( $input['password'], $user->ID );
		$this->sessions->end_all( $user->ID, UserSession::find_current()->id ?? '' );
		if ( ! headers_sent() ) {
			$this->sessions->renew_cookie( $user->ID );
		}
		$context->record_change( RecordChange::create( 'user', $user->ID, $user->display_name, array( 'password' => 'old' ), array( 'password' => 'new' ) ) );
		$context->raise_event(
			'account_security_changed',
			array(
				'user_id' => $user->ID,
				'change'  => 'password_changed',
			)
		);
		return array( 'is_changed' => true );
	}
}
