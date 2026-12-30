<?php
/**
 * Checks the first code of a new second step.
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
use use Pressylo\Platform\Auth\RecoveryCodes;;
use use Pressylo\Platform\Auth\TwoFactorCheck;;
use use Pressylo\Platform\Auth\TwoFactorMethodRepository;;
use use Pressylo\Platform\Auth\TwoFactorMethodType;;
use use Pressylo\Platform\Auth\UserSession;;
use use Pressylo\Platform\Auth\UserSessionRepository;;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Recovery codes are made with the first one. All other browsers are signed out.
 */
final class ConfirmSecondStep extends OwnAccountAction {

	/**
	 * What is needed.
	 *
	 * @param TwoFactorMethodRepository $methods     Second steps of all users.
	 * @param TwoFactorCheck            $second_step Codes and counting.
	 * @param UserSessionRepository     $sessions    Signed-in browsers.
	 */
	public function __construct(
		private readonly TwoFactorMethodRepository $methods,
		private readonly TwoFactorCheck $second_step,
		private readonly UserSessionRepository $sessions,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return self::describe(
			'accounts.confirm_second_step',
			__( 'Confirm a second step', 'pressylo' ),
			__( 'Checks the first code. From then on it is asked at each sign-in.', 'pressylo' ),
			ActionEffect::Write,
			array(
				'method' => InputFields::choice( TwoFactorMethodType::get_choices() ),
				'code'   => InputFields::text( 20, 1 ),
			),
			array(
				'recovery_codes' => array(
					'type'  => 'array',
					'items' => array( 'type' => 'string' ),
				),
			),
			needs_step_up: true,
			works_without_second_step: true,
			// Counted before the transaction, so many at once do not help.
			calls_per_minute: 10
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When the code is wrong.
	 */
	public function run( array $input, ActionContext $context ): array {
		$user = self::get_user( $context );
		$type = TwoFactorMethodType::from( $input['method'] );
		$this->second_step->count_try( $user->ID );
		$is_right = TwoFactorMethodType::AuthenticatorApp === $type
			? $this->methods->take_app_code( $user->ID, TwoFactorCheck::read_digits( $input['code'] ), false )
			: $this->second_step->take_sent_code( $user->ID, $input['code'] );
		if ( ! $is_right ) {
			throw ActionException::wrong_code();
		}
		$this->second_step->forget_tries( $user->ID );
		$this->methods->confirm( $user->ID, $type );
		$codes = array();
		if ( ! isset( $this->methods->count_by_type( $user->ID )[ TwoFactorMethodType::RecoveryCode->value ] ) ) {
			$codes = RecoveryCodes::create();
			$this->methods->save_recovery_codes( $user->ID, $codes );
		}
		$this->sessions->end_all( $user->ID, UserSession::find_current()->id ?? '', array( 'second_step_site_id' => get_current_blog_id() ) );
		$context->record_change( RecordChange::create( 'user', $user->ID, $user->display_name, array(), array( 'second_step' => $type->value ) ) );
		$context->raise_event(
			'account_security_changed',
			array(
				'user_id' => $user->ID,
				'change'  => 'second_step_added',
			)
		);
		return array( 'recovery_codes' => $codes );
	}
}
