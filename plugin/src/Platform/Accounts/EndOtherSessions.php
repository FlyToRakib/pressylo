<?php
/**
 * Signs all other devices out.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Accounts;

use use Pressylo\Platform\Actions\ActionContext;;
use use Pressylo\Platform\Actions\ActionDefinition;;
use use Pressylo\Platform\Actions\ActionEffect;;
use use Pressylo\Platform\Audit\RecordChange;;
use use Pressylo\Platform\Auth\UserSession;;
use use Pressylo\Platform\Auth\UserSessionRepository;;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * This one stays.
 */
final class EndOtherSessions extends OwnAccountAction {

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
			'accounts.end_other_sessions',
			__( 'Sign all other devices out', 'pressylo' ),
			__( 'Ends all sessions of the own account except this one.', 'pressylo' ),
			ActionEffect::Write,
			array(),
			array(
				'is_done' => array( 'type' => 'boolean' ),
			)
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
		$user = self::get_user( $context );
		$this->sessions->end_all( $user->ID, UserSession::find_current()->id ?? '' );
		$context->record_change( RecordChange::viewed( 'user', $user->ID, $user->display_name ) );
		return array( 'is_done' => true );
	}
}
