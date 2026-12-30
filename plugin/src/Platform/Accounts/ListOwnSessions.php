<?php
/**
 * Shows where the own account is signed in.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Accounts;

use use Pressylo\Platform\Actions\ActionContext;;
use use Pressylo\Platform\Actions\ActionDefinition;;
use use Pressylo\Platform\Actions\ActionEffect;;
use use Pressylo\Platform\Actions\InputFields;;
use use Pressylo\Platform\Auth\UserSession;;
use use Pressylo\Platform\Auth\UserSessionRepository;;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Address and browser of each sign-in.
 */
final class ListOwnSessions extends OwnAccountAction {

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
			'accounts.list_own_sessions',
			__( 'Show my devices', 'pressylo' ),
			__( 'Lists all browsers in which the own account is signed in.', 'pressylo' ),
			ActionEffect::Read,
			array(),
			array(
				'items' => InputFields::describe_list(
					array(
						'id'             => array( 'type' => 'string' ),
						'is_current'     => array( 'type' => 'boolean' ),
						'started_at'     => array( 'type' => 'integer' ),
						'last_active_at' => array( 'type' => 'integer' ),
						'ip_address'     => array( 'type' => 'string' ),
						'user_agent'     => array( 'type' => 'string' ),
					)
				),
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
		$current_id = UserSession::find_current()?->id;
		return array(
			'items' => array_map(
				static fn( UserSession $session ): array => array(
					'id'             => $session->id,
					'is_current'     => $session->id === $current_id,
					'started_at'     => $session->started_at,
					'last_active_at' => $session->last_active_at,
					'ip_address'     => $session->ip_address,
					'user_agent'     => $session->user_agent,
				),
				$this->sessions->get_all( $context->actor->user_id )
			),
		);
	}
}
