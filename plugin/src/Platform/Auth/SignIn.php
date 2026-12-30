<?php
/**
 * Lets people in.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Auth;

use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\Policy;
use Pressylo\Platform\Accounts\AccountStatus;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\AuditLog;
use Pressylo\Platform\Audit\RecordChange;
use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Limits\RateLimiter;
use WP_Error;
use WP_User;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Password or passkey, then the second step, then the session. All checks of
 * WordPress and of other security plugins run before a session starts.
 */
final class SignIn {

	/**
	 * Whether this class asks WordPress now. Then the second step follows later.
	 *
	 * @var bool
	 */
	private bool $is_running = false;

	/**
	 * What is needed.
	 *
	 * @param SignInLimiter         $limiter     Stops guessing.
	 * @param TwoFactorCheck        $second_step Second step.
	 * @param PasskeyChallenge      $passkeys    Passkeys.
	 * @param AccessTokenRepository $tokens      Remembers who has given the right password.
	 * @param UserSessionRepository $sessions    Starts sessions.
	 * @param Policy                $policy      Who may come in.
	 * @param Database              $database    Transactions.
	 * @param AuditLog              $audit_log   For locked accounts.
	 */
	public function __construct(
		private readonly SignInLimiter $limiter,
		private readonly TwoFactorCheck $second_step,
		private readonly PasskeyChallenge $passkeys,
		private readonly AccessTokenRepository $tokens,
		private readonly UserSessionRepository $sessions,
		private readonly Policy $policy,
		private readonly Database $database,
		private readonly AuditLog $audit_log,
	) {
	}

	/**
	 * First step with a password.
	 *
	 * @param string $identifier    Username or email address.
	 * @param string $password      The password.
	 * @param bool   $is_remembered The person wants to stay signed in.
	 * @param Actor  $visitor       Address of the visitor.
	 * @return array<string, mixed> "status", and what the second step needs.
	 * @throws ActionException When it is refused.
	 */
	public function with_password( string $identifier, #[\SensitiveParameter] string $password, bool $is_remembered, Actor $visitor ): array {
		$user         = self::find_user( $identifier );
		$wait_seconds = $this->count_try( $user, $identifier, $visitor );
		self::refuse_when_locked( $wait_seconds );
		if ( ! $user ) {
			// As much work as with a real account. Otherwise the time tells who has one.
			wp_hash_password( $password );
		}
		$result = $this->ask_wordpress( static fn(): WP_User|WP_Error => wp_authenticate( $user ? $user->user_login : $identifier, $password ) );
		if ( ! $user || ! $result instanceof WP_User || $result->ID !== $user->ID || ! $this->may_enter( $user ) ) {
			throw self::create_refusal();
		}
		$this->limiter->forget( "user:{$user->ID}", RateLimiter::get_connection( $visitor->address ) );
		$methods = $this->second_step->get_methods( $user );
		if ( $methods ) {
			return array(
				'status'  => 'second_step',
				'token'   => $this->create_waiting_token( $user, $is_remembered ),
				'methods' => $methods,
			);
		}
		return $this->start_session( $user, $is_remembered, false );
	}

	/**
	 * Remembers who has given the right password.
	 *
	 * @param WP_User $user          Who.
	 * @param bool    $is_remembered The person wants to stay signed in.
	 */
	public function create_waiting_token( WP_User $user, bool $is_remembered ): string {
		return $this->tokens->create( TokenPurpose::SecondStep, 'user', $user->ID, array( 'is_remembered' => $is_remembered ) );
	}

	/**
	 * Second steps of somebody who has given the right password.
	 *
	 * @param string $token From the first step.
	 * @return list<string>
	 */
	public function get_waiting_methods( string $token ): array {
		return $this->second_step->get_methods( $this->find_waiting_user( $token ) );
	}

	/**
	 * Sends a code to somebody who has given the right password.
	 *
	 * @param string $token From the first step.
	 * @throws ActionException When it is refused.
	 */
	public function send_code( string $token ): void {
		$user = $this->find_waiting_user( $token );
		if ( ! in_array( TwoFactorMethodType::EmailCode->value, $this->second_step->get_methods( $user ), true ) ) {
			throw ActionException::not_found();
		}
		$this->second_step->send_code( $user );
	}

	/**
	 * Second step with a code.
	 *
	 * @param string              $token From the first step.
	 * @param TwoFactorMethodType $type  Kind of code.
	 * @param string              $code  What was typed.
	 * @return array<string, mixed>
	 * @throws ActionException When it is refused.
	 */
	public function with_second_step( string $token, TwoFactorMethodType $type, string $code ): array {
		$user = $this->find_waiting_user( $token );
		$this->second_step->check( $user, $type, $code );
		$waiting = $this->tokens->take( TokenPurpose::SecondStep, $token ) ?? throw self::create_expired_error();
		return $this->start_session( $user, (bool) $waiting['details']['is_remembered'], true );
	}

	/**
	 * Sign-in with a passkey, instead of password and second step.
	 *
	 * @param array<string, string> $answer        See PasskeyChallenge::verify_sign_in().
	 * @param bool                  $is_remembered The person wants to stay signed in.
	 * @return array<string, mixed>
	 * @throws ActionException When it is refused.
	 */
	public function with_passkey( array $answer, bool $is_remembered ): array {
		$user = get_userdata( $this->passkeys->verify_sign_in( $answer ) );
		if ( ! $user ) {
			throw self::create_refusal();
		}
		return $this->start_session( $user, $is_remembered, true );
	}

	/**
	 * Watches wp-login.php and XML-RPC: whoever has a second step cannot go
	 * around it, a suspended account stays outside, and guessing is limited as
	 * in the Newsroom. A right password that comes too late gets the same
	 * answer as a wrong one.
	 *
	 * @param WP_User|WP_Error|null $user     What WordPress has found so far.
	 * @param string                $username What was typed. Empty when only the cookie is checked.
	 */
	public function check_wordpress_sign_in( WP_User|WP_Error|null $user, string $username ): WP_User|WP_Error|null {
		if ( $this->is_running || did_action( 'application_password_did_authenticate' ) ) {
			return $user;
		}
		if ( '' !== $username && ! $this->is_try_allowed( $username, $user instanceof WP_User ) ) {
			return new WP_Error( 'pressylo_account_locked', __( 'There were too many attempts. Please wait before you try again.', 'pressylo' ) );
		}
		if ( ! $user instanceof WP_User ) {
			return $user;
		}
		if ( ! Policy::is_administrator( $user ) && AccountStatus::Suspended === AccountStatus::get( $user->ID ) ) {
			return new WP_Error( 'incorrect_password', __( 'The name or the password is not right.', 'pressylo' ) );
		}
		// A cookie comes from a sign-in that was complete.
		return '' !== $username && $this->second_step->get_methods( $user ) ? new WP_Error( WordPressSignIn::SECOND_STEP, __( 'This account needs a second step. Please sign in with your browser.', 'pressylo' ), $user->ID ) : $user;
	}

	/**
	 * Counts a try outside of the Newsroom. Only accounts of the Newsroom are
	 * counted: others are the work of WordPress and its security plugins.
	 *
	 * @param string $username What was typed.
	 * @param bool   $is_right Whether the password was right.
	 */
	private function is_try_allowed( string $username, bool $is_right ): bool {
		$user = self::find_user( $username );
		if ( ! $user || ! $this->policy->is_staff( $user ) ) {
			return true;
		}
		$visitor = Actor::for_visitor();
		if ( $this->count_try( $user, $username, $visitor ) > 0 ) {
			return false;
		}
		if ( $is_right ) {
			$this->limiter->forget( "user:{$user->ID}", RateLimiter::get_connection( $visitor->address ) );
		}
		return true;
	}

	/**
	 * Says how long somebody has to wait.
	 *
	 * @param int $wait_seconds From count_try().
	 * @throws ActionException When it is more than nothing.
	 */
	private static function refuse_when_locked( int $wait_seconds ): void {
		if ( $wait_seconds > 0 ) {
			throw new ActionException( 'account_locked', esc_html__( 'There were too many attempts. Please wait before you try again.', 'pressylo' ), 429, array( 'retry_after' => (int) $wait_seconds ) );
		}
	}

	/**
	 * Counts a try before the password is checked.
	 *
	 * @param WP_User|null $user       Whose account, when there is one.
	 * @param string       $identifier What was typed.
	 * @param Actor        $visitor    Address of the visitor.
	 * @return int Seconds to wait, 0 when it is allowed.
	 */
	private function count_try( ?WP_User $user, string $identifier, Actor $visitor ): int {
		$wait_seconds = $this->limiter->count( $user ? "user:{$user->ID}" : 'name:' . strtolower( $identifier ), RateLimiter::get_connection( $visitor->address ) );
		if ( $wait_seconds > 0 && $user && $this->limiter->is_first_lock( $user->ID ) ) {
			$this->database->run_transaction( fn() => $this->audit_log->add_entries( $visitor, AuditGroup::Security, 'wordpress.lock_account', array( RecordChange::viewed( 'user', $user->ID, $user->display_name ) ) ) ); // phpcs:ignore WordPress.WP.CapitalPDangit.MisspelledInText -- Name of an action.
			/**
			 * An account does not accept passwords for a while.
			 *
			 * @since 0.1.0
			 *
			 * @param WP_User $user    Whose account.
			 * @param Actor   $visitor Address of the one who tried.
			 */
			do_action( 'pressylo_account_locked', $user, $visitor );
		}
		return $wait_seconds;
	}

	/**
	 * Starts the session after the last question to WordPress.
	 *
	 * @param WP_User $user            Who.
	 * @param bool    $is_remembered   The person wants to stay signed in.
	 * @param bool    $has_second_step With two factors or a passkey.
	 * @return array{status: string}
	 * @throws ActionException When it is refused.
	 */
	private function start_session( WP_User $user, bool $is_remembered, bool $has_second_step ): array {
		// Other plugins may refuse here, too. The password was checked before.
		$result = $has_second_step ? $this->ask_wordpress( static fn(): mixed => apply_filters( 'authenticate', $user, $user->user_login, '' ) ) : $user; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- A filter of WordPress.
		if ( ! $result instanceof WP_User || $result->ID !== $user->ID || ! $this->may_enter( $user ) ) {
			throw self::create_refusal();
		}
		$this->sessions->start( $user, $is_remembered, $has_second_step );
		/** This action is documented in wp-includes/user.php */
		do_action( 'wp_login', $user->user_login, $user ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- An action of WordPress.
		return array( 'status' => 'signed_in' );
	}

	/**
	 * Runs a check of WordPress without our own second step in it.
	 *
	 * @param callable(): mixed $question The check.
	 */
	private function ask_wordpress( callable $question ): mixed {
		$this->is_running = true;
		try {
			return $question();
		} finally {
			$this->is_running = false;
		}
	}

	/**
	 * Whether an account may come in. A suspended account and one without a
	 * role hear the same as with a wrong password.
	 *
	 * @param WP_User $user Who.
	 */
	private function may_enter( WP_User $user ): bool {
		return Policy::is_administrator( $user ) || array() !== $this->policy->get_current_roles( $user );
	}

	/**
	 * The account somebody means.
	 *
	 * @param string $identifier Username or email address.
	 */
	public static function find_user( string $identifier ): ?WP_User {
		$user = get_user_by( 'login', $identifier );
		if ( ! $user && str_contains( $identifier, '@' ) ) {
			$user = get_user_by( 'email', $identifier );
		}
		return $user ? $user : null;
	}

	/**
	 * Who has given the right password.
	 *
	 * @param string $token From the first step.
	 * @throws ActionException When it is too late.
	 */
	private function find_waiting_user( string $token ): WP_User {
		$waiting = $this->tokens->find( TokenPurpose::SecondStep, $token );
		$user    = $waiting ? get_userdata( $waiting['subject_id'] ) : false;
		return $user ? $user : throw self::create_expired_error();
	}

	/**
	 * The same words for every reason.
	 */
	private static function create_refusal(): ActionException {
		return new ActionException( 'sign_in_failed', __( 'The name or the password is not right, or the account is not active.', 'pressylo' ), 401 );
	}

	/**
	 * The refusal when the second step comes too late.
	 */
	private static function create_expired_error(): ActionException {
		return new ActionException( 'sign_in_expired', __( 'This took too long. Please start again.', 'pressylo' ), 401 );
	}
}
