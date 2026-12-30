<?php
/**
 * Removes an own second step.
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
 * Not the last one of somebody who must have one.
 */
final class RemoveSecondStep extends OwnAccountAction {

	/**
	 * What is needed.
	 *
	 * @param TwoFactorMethodRepository $methods  Second steps of all users.
	 * @param PasskeyRepository         $passkeys Passkeys of all users.
	 * @param SecuritySettings          $settings Who needs a second step.
	 */
	public function __construct(
		private readonly TwoFactorMethodRepository $methods,
		private readonly PasskeyRepository $passkeys,
		private readonly SecuritySettings $settings,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return self::describe(
			'accounts.remove_second_step',
			__( 'Remove a second step', 'pressylo' ),
			__( 'The own account is then protected less.', 'pressylo' ),
			ActionEffect::Write,
			array(
				'method' => InputFields::choice( TwoFactorMethodType::get_choices() ),
			),
			array(
				'is_removed' => array( 'type' => 'boolean' ),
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
	 * @throws ActionException When the role needs it.
	 */
	public function run( array $input, ActionContext $context ): array {
		$user   = self::get_user( $context );
		$type   = TwoFactorMethodType::from( $input['method'] );
		$others = array_diff( array_keys( $this->methods->count_by_type( $user->ID ) ), array( $type->value, TwoFactorMethodType::RecoveryCode->value ) );
		if ( ! $others && $this->settings->needs_second_step( $user ) && 0 === $this->passkeys->count_for( $user->ID ) ) {
			throw new ActionException( 'second_step_needed', esc_html__( 'Your role needs a second step. Add another one first.', 'pressylo' ), 409 );
		}
		$is_removed = $this->methods->delete( $user->ID, $type ) > 0;
		if ( ! $others ) {
			$this->methods->delete( $user->ID, TwoFactorMethodType::RecoveryCode );
		}
		if ( $is_removed ) {
			$context->record_change( RecordChange::create( 'user', $user->ID, $user->display_name, array( 'second_step' => $type->value ), array() ) );
			$context->raise_event(
				'account_security_changed',
				array(
					'user_id' => $user->ID,
					'change'  => 'second_step_removed',
				)
			);
		}
		return array( 'is_removed' => $is_removed );
	}
}
