<?php
/**
 * Lets the own session go on.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Accounts;

use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Audit\RecordChange;
use Pressylo\Platform\Auth\UserSessionRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Asks for the password or a passkey before, so it is as good as a new sign-in.
 */
final class ExtendOwnSession extends OwnAccountAction {

	/**
	 * What is needed.
	 *
	 * @param UserSessionRepository $sessions Signed-in browsers.
	 */
	public function __construct(
		private readonly UserSessionRepository $sessions,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return self::describe(
			'accounts.extend_own_session',
			__( 'Stay signed in', 'pressylo' ),
			__( 'Lets the session of this browser begin again.', 'pressylo' ),
			ActionEffect::Write,
			array(),
			array(
				'ends_at' => array( 'type' => 'integer' ),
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
	 */
	public function run( array $input, ActionContext $context ): array {
		$user    = self::get_user( $context );
		$ends_at = $this->sessions->extend_current( $user->ID );
		$context->record_change( RecordChange::viewed( 'user', $user->ID, $user->display_name ) );
		return array( 'ends_at' => $ends_at );
	}
}
