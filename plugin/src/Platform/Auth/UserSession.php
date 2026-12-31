<?php
/**
 * One signed-in browser.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Auth;

use WP_Session_Tokens;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WordPress keeps the session. This is what Pressylo adds to it.
 */
final readonly class UserSession {

	/**
	 * Name of our part in the session of WordPress.
	 */
	public const KEY = 'pressylo';

	private const CONFIRMATION_SECONDS = 10 * MINUTE_IN_SECONDS;

	/**
	 * A session.
	 *
	 * @param string $id                Random name, not secret.
	 * @param bool   $has_second_step   Signed in with two factors or a passkey.
	 * @param int    $confirmed_at      When the person last proved who they are.
	 * @param int    $last_active_at    Last request, a few minutes exact.
	 * @param int    $started_at        Sign-in.
	 * @param int    $ends_at           When it is over.
	 * @param string $ip_address        Address at the sign-in.
	 * @param string $user_agent        Browser at the sign-in.
	 */
	private function __construct(
		public string $id,
		public bool $has_second_step,
		public int $confirmed_at,
		public int $last_active_at,
		public int $started_at,
		public int $ends_at,
		public string $ip_address,
		public string $user_agent,
	) {
	}

	/**
	 * The session of this request. Null for programs and commands.
	 */
	public static function find_current(): ?self {
		$token = wp_get_session_token();
		$row   = '' === $token ? null : WP_Session_Tokens::get_instance( get_current_user_id() )->get( $token );
		return is_array( $row ) ? self::from_row( $row ) : null;
	}

	/**
	 * Reads what WordPress has stored.
	 *
	 * @param array<string, mixed> $row The session.
	 */
	public static function from_row( array $row ): self {
		$own = is_array( $row[ self::KEY ] ?? null ) ? $row[ self::KEY ] : array();
		return new self(
			(string) ( $own['id'] ?? '' ),
			// In a network each website has its own second steps.
			get_current_blog_id() === ( $own['second_step_site_id'] ?? 0 ),
			(int) ( $own['confirmed_at'] ?? 0 ),
			(int) ( $own['last_active_at'] ?? $row['login'] ?? 0 ),
			(int) ( $row['login'] ?? 0 ),
			(int) ( $row['expiration'] ?? 0 ),
			(string) ( $row['ip'] ?? '' ),
			(string) ( $row['ua'] ?? '' )
		);
	}

	/**
	 * Whether the person has just proved who they are.
	 */
	public function is_recently_confirmed(): bool {
		return time() - $this->confirmed_at < self::CONFIRMATION_SECONDS;
	}
}
