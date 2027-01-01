<?php
/**
 * Signed-in browsers of a user.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Auth;

use Pressylo\Platform\Data\Database;
use WP_Application_Passwords;
use WP_Session_Tokens;
use WP_User;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WordPress reads all sessions of a user, changes them and writes them back.
 * When a person signs in on two devices in the same moment, one is lost. Here
 * all changes wait for each other.
 */
final class UserSessionRepository {

	private const META_KEY       = 'session_tokens';
	private const ACTIVE_SECONDS = 2 * MINUTE_IN_SECONDS;

	/**
	 * Whether the session that is made now had a second step.
	 *
	 * @var bool
	 */
	private bool $next_has_second_step = false;

	/**
	 * What is needed.
	 *
	 * @param Database         $database The database.
	 * @param SecuritySettings $settings Length of a session.
	 */
	public function __construct(
		private readonly Database $database,
		private readonly SecuritySettings $settings,
	) {
	}

	/**
	 * Signs somebody in. The caller has checked everything.
	 *
	 * @param WP_User $user            Who.
	 * @param bool    $is_remembered   The person asked to stay signed in.
	 * @param bool    $has_second_step With two factors or a passkey.
	 */
	public function start( WP_User $user, bool $is_remembered, bool $has_second_step ): void {
		/** This filter is documented in wp-includes/pluggable.php */
		$seconds = (int) apply_filters( 'auth_cookie_expiration', $this->settings->get_session_seconds( $is_remembered ), $user->ID, $is_remembered ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- A filter of WordPress.
		$token   = $this->run_alone(
			$user->ID,
			function () use ( $user, $seconds, $has_second_step ): string {
				$this->next_has_second_step = $has_second_step;
				try {
					return WP_Session_Tokens::get_instance( $user->ID )->create( time() + $seconds );
				} finally {
					$this->next_has_second_step = false;
				}
			}
		);
		$this->set_cookie( $user->ID, $is_remembered, $token );
	}

	/**
	 * Lets the session of this browser begin again. The person has just proved
	 * who they are.
	 *
	 * @param int $user_id The person at this browser.
	 * @return int When it is over now.
	 */
	public function extend_current( int $user_id ): int {
		$session = UserSession::find_current();
		if ( ! $session ) {
			return 0;
		}
		$is_remembered = $session->ends_at - $session->started_at > $this->settings->get_session_seconds( false );
		$ends_at       = time() + $this->settings->get_session_seconds( $is_remembered );
		$this->change(
			$user_id,
			static function ( array $sessions ) use ( $ends_at ): array {
				$key = hash( 'sha256', wp_get_session_token() );
				if ( isset( $sessions[ $key ] ) ) {
					$sessions[ $key ] = array(
						'expiration' => $ends_at,
						'login'      => time(),
					) + $sessions[ $key ];
				}
				return $sessions;
			}
		);
		if ( ! headers_sent() ) {
			$this->set_cookie( $user_id, $is_remembered, wp_get_session_token() );
		}
		return $ends_at;
	}

	/**
	 * Gives this browser a new cookie after a new password: the old one contains
	 * a part of the old password. Who did not ask to stay signed in is still
	 * signed out when the browser is closed.
	 *
	 * @param int $user_id The person at this browser.
	 */
	public function renew_cookie( int $user_id ): void {
		$cookie        = wp_parse_auth_cookie( '', 'logged_in' );
		$seconds       = $cookie ? (int) $cookie['expiration'] - time() : 0;
		$is_remembered = $seconds > $this->settings->get_session_seconds( false );
		$this->set_cookie( $user_id, $is_remembered, wp_get_session_token() );
	}

	/**
	 * The cookie lasts as long as our settings say, not two weeks as in
	 * WordPress.
	 *
	 * @param int    $user_id       The person at this browser.
	 * @param bool   $is_remembered The person asked to stay signed in.
	 * @param string $token         Token of the session.
	 */
	private function set_cookie( int $user_id, bool $is_remembered, string $token ): void {
		$choose = fn(): int => $this->settings->get_session_seconds( $is_remembered );
		add_filter( 'auth_cookie_expiration', $choose, 1 );
		wp_set_auth_cookie( $user_id, $is_remembered, '', $token );
		remove_filter( 'auth_cookie_expiration', $choose, 1 );
	}

	/**
	 * Adds our part to each new session, also of wp-login.php.
	 *
	 * @param array<string, mixed> $information What WordPress and others keep.
	 * @return array<string, mixed>
	 */
	public function describe_new( array $information ): array {
		$information[ UserSession::KEY ] = array(
			'id'                  => bin2hex( random_bytes( 8 ) ),
			'second_step_site_id' => $this->next_has_second_step ? get_current_blog_id() : 0,
			'confirmed_at'        => time(),
			'last_active_at'      => time(),
		);
		return $information;
	}

	/**
	 * All sessions that are not over.
	 *
	 * @param int $user_id WordPress user.
	 * @return UserSession[]
	 */
	public function get_all( int $user_id ): array {
		return array_map( UserSession::from_row( ... ), array_values( $this->read( $user_id ) ) );
	}

	/**
	 * Changes our part of a session.
	 *
	 * @param int                  $user_id    WordPress user.
	 * @param string               $session_id See UserSession::$id.
	 * @param array<string, mixed> $changes    New values.
	 */
	public function update( int $user_id, string $session_id, array $changes ): void {
		if ( '' === $session_id ) {
			return;
		}
		$this->change(
			$user_id,
			static function ( array $sessions ) use ( $session_id, $changes ): array {
				foreach ( $sessions as $key => $session ) {
					if ( UserSession::from_row( $session )->id === $session_id ) {
						$sessions[ $key ][ UserSession::KEY ] = $changes + $session[ UserSession::KEY ];
					}
				}
				return $sessions;
			}
		);
	}

	/**
	 * Ends one session.
	 *
	 * @param int    $user_id    WordPress user.
	 * @param string $session_id See UserSession::$id.
	 */
	public function end( int $user_id, string $session_id ): void {
		$this->remove( $user_id, $session_id );
	}

	/**
	 * Ends all sessions, except one if wanted.
	 *
	 * @param int                  $user_id         WordPress user.
	 * @param string               $kept_session_id The one that stays, or empty.
	 * @param array<string, mixed> $changes         New values for the one that stays.
	 */
	public function end_all( int $user_id, string $kept_session_id = '', array $changes = array() ): void {
		$this->change(
			$user_id,
			static function ( array $sessions ) use ( $kept_session_id, $changes ): array {
				$kept = '' === $kept_session_id ? array() : array_filter( $sessions, static fn( array $session ): bool => UserSession::from_row( $session )->id === $kept_session_id );
				return array_map( static fn( array $session ): array => array( UserSession::KEY => $changes + $session[ UserSession::KEY ] ) + $session, $kept );
			}
		);
	}

	/**
	 * Ends everything, also passwords that programs use. For an account that
	 * may be in the wrong hands.
	 *
	 * @param int $user_id WordPress user.
	 */
	public function end_all_with_programs( int $user_id ): void {
		$this->end_all( $user_id );
		WP_Application_Passwords::delete_all_application_passwords( $user_id );
		/**
		 * An account may be in the wrong hands, or is closed. Everything that works
		 * without its password must end, such as keys for programs.
		 *
		 * @since 1.0.0
		 *
		 * @param int $user_id WordPress user.
		 */
		do_action( 'pressylo_account_programs_ended', $user_id );
	}

	/**
	 * Remembers that the person is here, or ends a session that was idle for
	 * too long.
	 *
	 * @return bool False when it was ended.
	 */
	public function check_idle_time(): bool {
		$session = UserSession::find_current();
		if ( ! $session ) {
			return true;
		}
		$user_id = get_current_user_id();
		if ( '' === $session->id ) {
			$this->adopt( $user_id, wp_get_session_token() );
			return true;
		}
		$idle_seconds = time() - $session->last_active_at;
		$most_seconds = $this->settings->get_idle_seconds();
		if ( $most_seconds > 0 && $idle_seconds > $most_seconds ) {
			$this->remove( $user_id, $session->id );
			return false;
		}
		if ( $idle_seconds > self::ACTIVE_SECONDS ) {
			$this->update( $user_id, $session->id, array( 'last_active_at' => time() ) );
		}
		return true;
	}

	/**
	 * Adds our part to a session that is older than Pressylo on this website.
	 * The person must confirm who they are before dangerous things.
	 *
	 * @param int    $user_id WordPress user.
	 * @param string $token   Token of the session.
	 */
	private function adopt( int $user_id, string $token ): void {
		$own = array( 'confirmed_at' => 0 ) + $this->describe_new( array() )[ UserSession::KEY ];
		$this->change(
			$user_id,
			static function ( array $sessions ) use ( $token, $own ): array {
				$key = hash( 'sha256', $token );
				if ( isset( $sessions[ $key ] ) ) {
					$sessions[ $key ] += array( UserSession::KEY => $own );
				}
				return $sessions;
			}
		);
	}

	/**
	 * Takes one session out of the list.
	 *
	 * @param int    $user_id    Person.
	 * @param string $session_id Session.
	 */
	private function remove( int $user_id, string $session_id ): void {
		$this->change( $user_id, static fn( array $sessions ): array => array_filter( $sessions, static fn( array $session ): bool => UserSession::from_row( $session )->id !== $session_id ) );
	}

	/**
	 * Changes the sessions of a user while nobody else does.
	 *
	 * @param int                                                                                $user_id WordPress user.
	 * @param callable(array<string, array<string, mixed>>): array<string, array<string, mixed>> $change  Gets and gives all sessions.
	 */
	private function change( int $user_id, callable $change ): void {
		if ( $user_id < 1 ) {
			return;
		}
		$this->run_alone(
			$user_id,
			function () use ( $user_id, $change ): string {
				$sessions = $change( $this->read( $user_id ) );
				if ( $sessions ) {
					update_user_meta( $user_id, self::META_KEY, $sessions );
				} else {
					delete_user_meta( $user_id, self::META_KEY );
				}
				return '';
			}
		);
	}

	/**
	 * Does something with the sessions of a user while nobody else does.
	 *
	 * @param int                $user_id WordPress user.
	 * @param callable(): string $work    What to do.
	 */
	private function run_alone( int $user_id, callable $work ): string {
		global $wpdb;
		return $this->database->run_transaction(
			function () use ( $user_id, $work, $wpdb ): string {
				$this->database->after_rollback(
					static function () use ( $user_id ): void {
						wp_cache_delete( $user_id, 'user_meta' );
					}
				);
				$this->database->select_value( 'SELECT ID FROM %i WHERE ID = %d FOR UPDATE', array( $wpdb->users, $user_id ) );
				// What was read before the others had finished is old.
				wp_cache_delete( $user_id, 'user_meta' );
				return $work();
			}
		);
	}

	/**
	 * What WordPress has stored, without sessions that are over.
	 *
	 * @param int $user_id WordPress user.
	 * @return array<string, array<string, mixed>> By the hash of the token.
	 */
	private function read( int $user_id ): array {
		$sessions = get_user_meta( $user_id, self::META_KEY, true );
		return is_array( $sessions ) ? array_filter( $sessions, static fn( mixed $session ): bool => is_array( $session ) && ( $session['expiration'] ?? 0 ) > time() ) : array();
	}
}
