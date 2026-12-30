<?php
/**
 * Removes a passkey.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Accounts;

use use Pressylo\Platform\Actions\ActionContext;;
use use Pressylo\Platform\Actions\ActionDefinition;;
use use Pressylo\Platform\Actions\ActionEffect;;
use use Pressylo\Platform\Actions\ActionException;;
use use Pressylo\Platform\Actions\InputFields;;
use use Pressylo\Platform\Audit\RecordChange;;
use use Pressylo\Platform\Auth\PasskeyRepository;;
use use Pressylo\Platform\Auth\SecuritySettings;;
use use Pressylo\Platform\Auth\TwoFactorMethodRepository;;
use use Pressylo\Platform\Auth\TwoFactorMethodType;;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Not the last protection of somebody who must have one.
 */
final class RemovePasskey extends OwnAccountAction {

	/**
	 * What is needed.
	 *
	 * @param PasskeyRepository         $passkeys Passkeys of all users.
	 * @param TwoFactorMethodRepository $methods  Second steps of all users.
	 * @param SecuritySettings          $settings Who needs a second step.
	 */
	public function __construct(
		private readonly PasskeyRepository $passkeys,
		private readonly TwoFactorMethodRepository $methods,
		private readonly SecuritySettings $settings,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return self::describe(
			'accounts.remove_passkey',
			__( 'Remove a passkey', 'pressylo' ),
			__( 'The passkey does not work any more.', 'pressylo' ),
			ActionEffect::Write,
			array(
				'id' => InputFields::id(),
			),
			array(
				'id' => array( 'type' => 'integer' ),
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
	 * @throws ActionException When the role needs it, or there is none.
	 */
	public function run( array $input, ActionContext $context ): array {
		$user   = self::get_user( $context );
		$others = array_diff( array_keys( $this->methods->count_by_type( $user->ID ) ), array( TwoFactorMethodType::RecoveryCode->value ) );
		if ( ! $others && 1 === $this->passkeys->count_for( $user->ID ) && $this->settings->needs_second_step( $user ) ) {
			throw new ActionException( 'second_step_needed', esc_html__( 'Your role needs a second step. Add another one first.', 'pressylo' ), 409 );
		}
		if ( 0 === $this->passkeys->delete( $user->ID, $input['id'] ) ) {
			throw ActionException::not_found();
		}
		$context->record_change( RecordChange::create( 'user', $user->ID, $user->display_name, array( 'passkey' => $input['id'] ), array() ) );
		$context->raise_event(
			'account_security_changed',
			array(
				'user_id' => $user->ID,
				'change'  => 'passkey_removed',
			)
		);
		return array( 'id' => $input['id'] );
	}
}
