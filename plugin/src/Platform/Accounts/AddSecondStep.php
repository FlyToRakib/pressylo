<?php
/**
 * Begins a new second step.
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
use use Pressylo\Platform\Auth\TimeBasedCode;;
use use Pressylo\Platform\Auth\TwoFactorCheck;;
use use Pressylo\Platform\Auth\TwoFactorMethodRepository;;
use use Pressylo\Platform\Auth\TwoFactorMethodType;;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * It counts only after the first right code.
 */
final class AddSecondStep extends OwnAccountAction {

	/**
	 * What is needed.
	 *
	 * @param TwoFactorMethodRepository $methods     Second steps of all users.
	 * @param TwoFactorCheck            $second_step Codes and counting.
	 */
	public function __construct(
		private readonly TwoFactorMethodRepository $methods,
		private readonly TwoFactorCheck $second_step,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return self::describe(
			'accounts.add_second_step',
			__( 'Add a second step', 'pressylo' ),
			__( 'Shows the secret for an authenticator app, or sends a first code by email.', 'pressylo' ),
			ActionEffect::Write,
			array(
				'method' => InputFields::choice( TwoFactorMethodType::get_choices() ),
			),
			array(
				'secret'  => array( 'type' => 'string' ),
				'address' => array( 'type' => 'string' ),
			),
			needs_step_up: true,
			works_without_second_step: true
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
		$user   = self::get_user( $context );
		$type   = TwoFactorMethodType::from( $input['method'] );
		$secret = TwoFactorMethodType::AuthenticatorApp === $type ? TimeBasedCode::create_secret() : '';
		$this->methods->begin( $user->ID, $type, $secret );
		if ( '' === $secret ) {
			$this->second_step->send_code( $user );
		}
		$context->record_change( RecordChange::viewed( 'user', $user->ID, $user->display_name ) );
		return array(
			'secret'  => $secret,
			'address' => '' === $secret ? '' : TimeBasedCode::create_address( $secret, $user->user_login, wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ),
		);
	}
}
