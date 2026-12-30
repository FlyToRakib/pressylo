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
use Pressylo\Platform\Events\Events;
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

	private const LOCKED = 'account_locked';

	/**
	 * Whether this class asks WordPress now. Then the second step follows later.
	 *
	 * @var bool
	 */
	private bool $is_running = false;

	/**
	 * Who has given a right application password in this request.
	 *
	 * @var int
	 */
	private int $program_user_id = 0;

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
		$user    = self::find_user( $identifier );
		$refusal = $this->count_try( $user, $identifier, $visitor );
		if ( $refusal && self::LOCKED === $refusal->error_code ) {
			throw $refusal;
		}
		if ( ! $user || $refusal ) {
			// As much work as with a real account. Otherwise the time tells who has one.
			wp_hash_password( $password );
		}
		if ( $refusal ) {
			throw $refusal;
		}
		$result = $this->ask_wordpress( static fn(): WP_User|WP_Error => wp_authenticate( $user ? $user->user_login : $identifier, $password ) );
		if ( ! $user || ! $result instanceof WP_User || $result->ID !== $user->ID || ! $this->policy->may_enter( $user ) ) {
			throw self::create_refusal();
		}
		$this->limiter->forget( "user:{$user->ID}", RateLimiter::get_connection( $visitor->address ), strtolower( $identifier ) );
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
	 * Remembers whose application password was right. One request can hold
	 * several sign-ins, so this counts for nobody else.
	 *
	 * @param int $user_id WordPress user.
	 */
	public function remember_program( int $user_id ): void {
		$this->program_user_id = $user_id;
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
		if ( $this->is_running || ( $user instanceof WP_User && $user->ID === $this->program_user_id ) ) {
			return $user;
		}
		$refusal = '' === $username ? null : $this->count_wordpress_try( $username, $user instanceof WP_User );
		if ( $refusal ) {
			return self::LOCKED === $refusal->error_code ? new WP_Error( 'pressylo_account_locked', $refusal->getMessage() ) : new WP_Error( 'incorrect_password', __( 'The name or the password is not right.', 'pressylo' ) );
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
	 * Counts a try outside of the Newsroom. Only accounts with a role of ours
	 * are counted: others are the work of WordPress and its security plugins.
	 *
	 * @param string $username What was typed.
	 * @param bool   $is_right Whether the password was right.
	 * @return ActionException|null The refusal, when there were too many.
	 */
	private function count_wordpress_try( string $username, bool $is_right ): ?ActionException {
		$user = self::find_user( $username );
		if ( ! $user || ! $this->policy->may_enter( $user ) ) {
			return null;
		}
		$visitor = Actor::for_visitor();
		$refusal = $this->count_try( $user, $username, $visitor );
		if ( ! $refusal && $is_right ) {
			$this->limiter->forget( "user:{$user->ID}", RateLimiter::get_connection( $visitor->address ), strtolower( $username ) );
		}
		return $refusal;
	}

	/**
	 * Counts a try before the password is checked.
	 *
	 * @param WP_User|null $user       Whose account, when there is one.
	 * @param string       $identifier What was typed.
	 * @param Actor        $visitor    Address of the visitor.
	 * @return ActionException|null The refusal, when there were too many. It speaks of a lock only when the same words were typed too often.
	 */
	private function count_try( ?WP_User $user, string $identifier, Actor $visitor ): ?ActionException {
		$connection   = RateLimiter::get_connection( $visitor->address );
		$typed        = strtolower( $identifier );
		$typed_wait   = $this->limiter->count_typed( $typed, $connection );
		$wait_seconds = max( $typed_wait, $this->limiter->count( $user ? "user:{$user->ID}" : "name:{$typed}", $connection ) );
		if ( $wait_seconds > 0 && $user && $this->limiter->is_first_lock( $user->ID ) ) {
			$this->database->run_transaction( fn() => $this->audit_log->add_entries( $visitor, AuditGroup::Security, 'wordpress.lock_account', array( RecordChange::viewed( 'user', $user->ID, $user->display_name ) ) ) ); // phpcs:ignore WordPress.WP.CapitalPDangit.MisspelledInText -- Name of an action.
			Events::send( 'account_locked', array( 'user_id' => $user->ID ), $visitor );
		}
		if ( $typed_wait > 0 ) {
			return new ActionException( self::LOCKED, __( 'There were too many attempts. Please wait before you try again.', 'pressylo' ), 429, array( 'retry_after' => $typed_wait ) );
		}
		return $wait_seconds > 0 ? self::create_refusal() : null;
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
		if ( ! $result instanceof WP_User || $result->ID !== $user->ID || ! $this->policy->may_enter( $user ) ) {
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
