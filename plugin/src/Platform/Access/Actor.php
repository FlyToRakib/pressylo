<?php
/**
 * Who is asking.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Access;

use Pressylo\Platform\Auth\UserSession;
use WP_User;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The person or the system behind a request.
 */
final readonly class Actor {

	/**
	 * Somebody.
	 *
	 * @param int              $user_id            WordPress user. 0 for a visitor or the system.
	 * @param string           $name               Name at this moment, for the audit log.
	 * @param Surface          $surface            Where the request came from.
	 * @param int              $surface_id         Key, connection or automation that was used. 0 for none.
	 * @param bool             $is_system          Pressylo itself.
	 * @param bool             $is_interactive     A person who uses the Newsroom in a browser.
	 * @param bool             $has_recent_step_up The person has just confirmed who they are.
	 * @param string           $address            Internet address of the connection.
	 * @param bool             $has_second_step    The person has signed in with a second step or a passkey.
	 * @param ActorLimits|null $limits    What a program may do at most. Null for a person.
	 */
	private function __construct(
		public int $user_id,
		public string $name,
		public Surface $surface,
		public int $surface_id = 0,
		public bool $is_system = false,
		public bool $is_interactive = false,
		public bool $has_recent_step_up = false,
		public string $address = '',
		public bool $has_second_step = false,
		public ?ActorLimits $limits = null,
	) {
	}

	/**
	 * The user of this web request.
	 *
	 * @param Surface $surface The door it came through.
	 */
	public static function from_request( Surface $surface ): self {
		$user = wp_get_current_user();
		// WordPress sets this only when the sign-in cookie was valid. Together
		// with the nonce it proves that a person uses the Newsroom in a browser.
		$has_cookie = true === ( $GLOBALS['wp_rest_auth_cookie'] ?? null ) && null === rest_get_authenticated_app_password();
		$session    = $has_cookie ? UserSession::find_current() : null;
		return new self(
			$user->ID,
			self::get_user_name( $user ),
			Surface::Newsroom === $surface && ! $has_cookie ? Surface::Api : $surface,
			is_interactive: Surface::Newsroom === $surface && $has_cookie && $user->ID > 0,
			has_recent_step_up: $session && $session->is_recently_confirmed(),
			address: VisitorAddress::read(),
			has_second_step: $session && $session->has_second_step,
		);
	}

	/**
	 * Somebody who has not signed in yet.
	 */
	public static function for_visitor(): self {
		return new self( 0, '', Surface::Newsroom, address: VisitorAddress::read() );
	}

	/**
	 * Pressylo itself.
	 */
	public static function for_system(): self {
		return new self( 0, 'Pressylo', Surface::System, is_system: true );
	}

	/**
	 * A certain user, for work that this person started earlier.
	 *
	 * @param int     $user_id    WordPress user.
	 * @param Surface $surface    Where the work comes from.
	 * @param int     $surface_id Key, connection or automation.
	 * @param bool    $is_present Whether this is the person's own request, e.g. while signing in.
	 */
	public static function for_user( int $user_id, Surface $surface, int $surface_id = 0, bool $is_present = false ): self {
		$user = get_userdata( $user_id );
		return new self( $user ? $user_id : 0, $user ? self::get_user_name( $user ) : '', $surface, $surface_id, address: $is_present ? VisitorAddress::read() : '' );
	}

	/**
	 * A program with a key or connection of a person.
	 *
	 * @param int         $user_id    WordPress user.
	 * @param Surface     $surface    Api or Mcp.
	 * @param int         $surface_id Key or connection.
	 * @param ActorLimits $limits     What it may do at most.
	 */
	public static function for_program( int $user_id, Surface $surface, int $surface_id, ActorLimits $limits ): self {
		$user = get_userdata( $user_id );
		return new self( $user ? $user_id : 0, $user ? self::get_user_name( $user ) : '', $surface, $surface_id, address: VisitorAddress::read(), limits: $limits );
	}

	/**
	 * The same one without some rights, for work whose answer goes to others.
	 *
	 * @param list<string> $permissions What it must not do.
	 */
	public function without( array $permissions ): self {
		$limits = new ActorLimits( $this->limits?->permissions, $this->limits->section_ids ?? array(), array( ...( $this->limits->refused ?? array() ), ...$permissions ) );
		return new self( $this->user_id, $this->name, $this->surface, $this->surface_id, address: $this->address, limits: $limits );
	}

	/**
	 * Name of a user.
	 *
	 * @param WP_User $user A user.
	 */
	private static function get_user_name( WP_User $user ): string {
		return mb_substr( (string) $user->display_name, 0, 190 );
	}
}
