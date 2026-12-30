<?php
/**
 * Signs one device out.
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
use use Pressylo\Platform\Auth\UserSession;;
use use Pressylo\Platform\Auth\UserSessionRepository;;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * "current" is this one.
 */
final class EndOwnSession extends OwnAccountAction {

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
			'accounts.end_own_session',
			__( 'Sign a device out', 'pressylo' ),
			__( 'Ends one session of the own account.', 'pressylo' ),
			ActionEffect::Write,
			array(
				'session' => InputFields::text( 16, 1 ),
			),
			array(
				'is_current' => array( 'type' => 'boolean' ),
			),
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
		$user       = self::get_user( $context );
		$current_id = UserSession::find_current()->id ?? '';
		$is_current = 'current' === $input['session'] || $current_id === $input['session'];
		$this->sessions->end( $user->ID, $is_current ? $current_id : $input['session'] );
		if ( $is_current && ! headers_sent() ) {
			wp_clear_auth_cookie();
		}
		$context->record_change( RecordChange::viewed( 'user', $user->ID, $user->display_name ) );
		return array( 'is_current' => $is_current );
	}
}
