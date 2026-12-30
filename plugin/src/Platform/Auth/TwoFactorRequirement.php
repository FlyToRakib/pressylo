<?php
/**
 * Nobody goes around the second step.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Auth;

use use Pressylo\Platform\Access\Actor;;
use use Pressylo\Platform\Actions\ActionDefinition;;
use use Pressylo\Platform\Actions\ActionException;;
use use WeakMap;;
use use WP_User;;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Asked at each action, so no other way to sign in can go around it.
 */
final class TwoFactorRequirement {

	/**
	 * Who may go on. An action can run others inside, for the same person in
	 * the same request. Each request makes its own actor.
	 *
	 * @var WeakMap<Actor, true>
	 */
	private WeakMap $cleared;

	/**
	 * What is needed.
	 *
	 * @param TwoFactorCheck   $check    What a person has set up.
	 * @param SecuritySettings $settings Who needs a second step.
	 */
	public function __construct(
		private readonly TwoFactorCheck $check,
		private readonly SecuritySettings $settings,
	) {
		$this->cleared = new WeakMap();
	}

	/**
	 * Lets the person go on, or tells what is missing. Programs have their own
	 * keys, which only a signed-in person can make.
	 *
	 * @param Actor            $actor      Who is asking.
	 * @param ActionDefinition $definition What the person wants to do.
	 * @throws ActionException When something is missing.
	 */
	public function check( Actor $actor, ActionDefinition $definition ): void {
		if ( ! $actor->is_interactive || $actor->has_second_step || isset( $this->cleared[ $actor ] ) ) {
			return;
		}
		$user    = get_userdata( $actor->user_id );
		$is_open = $definition->works_without_second_step;
		if ( ! $user ) {
			return;
		}
		// Whoever has a second step already must use it before adding another one.
		if ( ( ! $is_open || $definition->needs_step_up ) && $this->check->get_methods( $user ) ) {
			throw new ActionException( 'second_step_required', esc_html__( 'Please sign in again with your second step.', 'pressylo' ), 403 );
		}
		if ( $is_open ) {
			return;
		}
		if ( $this->settings->needs_second_step( $user ) ) {
			throw new ActionException( 'second_step_setup_required', esc_html__( 'Your role needs a second step at sign-in. Please set it up first.', 'pressylo' ), 403 );
		}
		$this->cleared[ $actor ] = true;
	}

	/**
	 * Whether a person needs a second step but has none. A password for a
	 * program would be a way around it.
	 *
	 * @param WP_User $user A user.
	 */
	public function is_setup_missing( WP_User $user ): bool {
		return $this->settings->needs_second_step( $user ) && ! $this->check->get_methods( $user );
	}
}
