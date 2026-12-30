<?php
/**
 * Prepares a new passkey.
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
use use Pressylo\Platform\Auth\PasskeyChallenge;;
use use Pressylo\Platform\Auth\PasskeyRepository;;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Gives the browser what it needs.
 */
final class StartPasskey extends OwnAccountAction {

	/**
	 * What is needed.
	 *
	 * @param PasskeyChallenge  $challenge Asks and checks.
	 * @param PasskeyRepository $passkeys  Passkeys of all users.
	 */
	public function __construct(
		private readonly PasskeyChallenge $challenge,
		private readonly PasskeyRepository $passkeys,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return self::describe(
			'accounts.start_passkey',
			__( 'Prepare a passkey', 'pressylo' ),
			__( 'Gives the browser a challenge to make a new passkey.', 'pressylo' ),
			ActionEffect::Write,
			array(),
			array(
				'options' => array(
					'type'                 => 'object',
					'additionalProperties' => true,
				),
			),
			needs_step_up: true,
			works_without_second_step: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Not needed.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When there are too many.
	 */
	public function run( array $input, ActionContext $context ): array {
		$user = self::get_user( $context );
		if ( $this->passkeys->count_for( $user->ID ) >= PasskeyRepository::MOST_PASSKEYS ) {
			throw new ActionException( 'too_many_passkeys', esc_html__( 'You have ten passkeys already. Remove one first.', 'pressylo' ), 409 );
		}
		$context->record_change( RecordChange::viewed( 'user', $user->ID, $user->display_name ) );
		return array( 'options' => $this->challenge->create_for_registration( $user ) );
	}
}
