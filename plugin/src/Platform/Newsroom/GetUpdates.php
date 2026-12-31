<?php
/**
 * Tells the open app what is new.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Newsroom;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Auth\UserSession;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The one small question that the open Newsroom asks every minute.
 */
final class GetUpdates extends Action {

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'platform.get_updates',
			__( 'Show what is new', 'pressylo' ),
			__( 'Shows how many things wait for the person.', 'pressylo' ),
			ActionEffect::Read,
			'',
			InputFields::describe( array() ),
			InputFields::describe(
				array(
					'version'         => array( 'type' => 'string' ),
					'session_seconds' => array( 'type' => 'integer' ),
					'counters'        => array(
						'type'                 => 'object',
						'additionalProperties' => array( 'type' => 'integer' ),
					),
				)
			),
			is_interactive_only: true,
			is_about_own_account: true,
			works_without_second_step: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Nothing.
	 * @param ActionContext        $context Who is asking.
	 * @return array{version: string, session_seconds: int, counters: object}
	 */
	public function run( array $input, ActionContext $context ): array {
		/**
		 * Numbers beside the items of the menu. Each one must be one fast query.
		 *
		 * @param array<string, int>              $counters Number by menu item.
		 * @param \Pressylo\Platform\Access\Actor $actor    Who is asking.
		 */
		$counters = apply_filters( 'pressylo_newsroom_counters', array(), $context->actor );
		return array(
			'version'         => PRESSYLO_VERSION,
			// How long the session still lasts.
			'session_seconds' => max( 0, ( UserSession::find_current()->ends_at ?? 0 ) - time() ),
			'counters'        => (object) array_filter( is_array( $counters ) ? $counters : array(), 'is_int' ),
		);
	}
}
