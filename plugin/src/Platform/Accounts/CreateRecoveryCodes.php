<?php
/**
 * Makes new recovery codes.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Accounts;

use use Pressylo\Platform\Actions\ActionContext;;
use use Pressylo\Platform\Actions\ActionDefinition;;
use use Pressylo\Platform\Actions\ActionEffect;;
use use Pressylo\Platform\Actions\ActionException;;
use use Pressylo\Platform\Audit\RecordChange;;
use use Pressylo\Platform\Auth\RecoveryCodes;;
use use Pressylo\Platform\Auth\TwoFactorMethodRepository;;
use use Pressylo\Platform\Auth\TwoFactorMethodType;;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The older ones stop working.
 */
final class CreateRecoveryCodes extends OwnAccountAction {

	/**
	 * What is needed.
	 *
	 * @param TwoFactorMethodRepository $methods Second steps of all users.
	 */
	public function __construct(
		private readonly TwoFactorMethodRepository $methods,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return self::describe(
			'accounts.create_recovery_codes',
			__( 'Make new recovery codes', 'pressylo' ),
			__( 'Shows ten new codes once. All older codes stop working.', 'pressylo' ),
			ActionEffect::Write,
			array(),
			array(
				'recovery_codes' => array(
					'type'  => 'array',
					'items' => array( 'type' => 'string' ),
				),
			),
			needs_step_up: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Not needed.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When there is no second step.
	 */
	public function run( array $input, ActionContext $context ): array {
		$user = self::get_user( $context );
		if ( ! array_diff( array_keys( $this->methods->count_by_type( $user->ID ) ), array( TwoFactorMethodType::RecoveryCode->value ) ) ) {
			throw new ActionException( 'no_second_step', esc_html__( 'Add a second step first.', 'pressylo' ), 409 );
		}
		$codes = RecoveryCodes::create();
		$this->methods->save_recovery_codes( $user->ID, $codes );
		$context->record_change( RecordChange::create( 'user', $user->ID, $user->display_name, array(), array( 'recovery_codes' => 'new' ) ) );
		return array( 'recovery_codes' => $codes );
	}
}
