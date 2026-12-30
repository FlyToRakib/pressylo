<?php
/**
 * The person proves once more who they are.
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
use use Pressylo\Platform\Auth\StepUp;;
use use Pressylo\Platform\Auth\TwoFactorMethodType;;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Needed before dangerous things, when the sign-in was more than ten minutes ago.
 */
final class ConfirmIdentity extends OwnAccountAction {

	/**
	 * What is needed.
	 *
	 * @param StepUp $step_up Checks and remembers it.
	 */
	public function __construct(
		private readonly StepUp $step_up,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return self::describe(
			'accounts.confirm_identity',
			__( 'Confirm that it is me', 'pressylo' ),
			__( 'Checks the password or a code of the authenticator app.', 'pressylo' ),
			ActionEffect::Write,
			array(
				'proof'  => InputFields::text( 4096, 1 ),
				'method' => array( 'default' => 'password' ) + InputFields::choice( array( 'password', TwoFactorMethodType::AuthenticatorApp->value ) ),
			),
			array(
				'is_confirmed' => array( 'type' => 'boolean' ),
			),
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
	 */
	public function run( array $input, ActionContext $context ): array {
		$user = self::get_user( $context );
		$this->step_up->confirm( $user->ID, $input['method'], $input['proof'] );
		$context->record_change( RecordChange::viewed( 'user', $user->ID, $user->display_name ) );
		return array( 'is_confirmed' => true );
	}
}
