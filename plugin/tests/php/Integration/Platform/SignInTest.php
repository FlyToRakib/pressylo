<?php
/**
 * Tests of the sign-in.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Platform;

use Pressylo\Platform\Access\RoleAssignment;
use Pressylo\Platform\Access\RoleAssignmentRepository;
use Pressylo\Platform\Access\ScopeType;
use Pressylo\Platform\Access\VisitorAddress;
use Pressylo\Platform\Accounts\AccountStatus;
use Pressylo\Platform\Auth\SecuritySettings;
use Pressylo\Platform\Auth\SignIn;
use Pressylo\Platform\Auth\SignInLimiter;
use Pressylo\Platform\Auth\TimeBasedCode;
use Pressylo\Platform\Auth\UserSession;
use Pressylo\Tests\Integration\IntegrationTestCase;
use Pressylo\Tests\Integration\SoftwarePasskey;
use WP_Error;
use WP_Session_Tokens;
use WP_User;

/**
 * Who comes in, who does not, and what a stranger can learn.
 */
final class SignInTest extends IntegrationTestCase {

	private const PASSWORD = 'Green lamps over 9 hills';

	/**
	 * Who signs in.
	 *
	 * @var WP_User
	 */
	private WP_User $user;

	protected function setUp(): void {
		parent::setUp();
		$this->user = $this->create_person( 'reporter', self::PASSWORD );
		$this->wait_for_a_new_window();
	}

	/**
	 * Tries to sign in.
	 *
	 * @return array{0: int, 1: array<string, mixed>}
	 */
	private function try_password( string $identifier, string $password = self::PASSWORD ): array {
		return $this->post(
			'sign-in',
			array(
				'identifier' => $identifier,
				'password'   => $password,
			)
		);
	}

	private function count_sessions(): int {
		wp_cache_flush();
		return count( WP_Session_Tokens::get_instance( $this->user->ID )->get_all() );
	}

	/**
	 * Sets up an authenticator app and returns its secret and the recovery codes.
	 *
	 * @return array{0: string, 1: list<string>}
	 */
	private function add_app(): array {
		$this->open_session( $this->user );
		$secret = $this->run_action( 'accounts.add_second_step', array( 'method' => 'authenticator_app' ) )['secret'];
		$codes  = $this->run_action(
			'accounts.confirm_second_step',
			array(
				'method' => 'authenticator_app',
				'code'   => TimeBasedCode::create_code( $secret, intdiv( time(), 30 ) - 1 ),
			)
		)['recovery_codes'];
		$this->sign_out();
		return array( $secret, $codes );
	}

	public function test_username_and_email_work(): void {
		foreach ( array( $this->user->user_login, strtoupper( $this->user->user_email ) ) as $identifier ) {
			self::assertSame( array( 200, array( 'status' => 'signed_in' ) ), $this->try_password( $identifier ), $identifier );
		}
		self::assertSame( 2, $this->count_sessions() );
		self::assertSame( array( 'wordpress.sign_in', 'wordpress.sign_in' ), array_slice( array_column( self::read_rows( 'audit_log_entries' ), 'action' ), -2 ) ); // phpcs:ignore WordPress.WP.CapitalPDangit.MisspelledInText -- Name of an action.
	}

	public function test_wrong_name_wrong_password_and_closed_accounts_look_the_same(): void {
		$wrong_password = $this->try_password( $this->user->user_login, 'wrong' );
		self::assertSame( 401, $wrong_password[0] );
		self::assertSame( $wrong_password, $this->try_password( 'nobody_has_this_name', 'wrong' ) );
		AccountStatus::Suspended->save( $this->user->ID );
		self::assertSame( $wrong_password, $this->try_password( $this->user->user_login ) );
		self::assertSame( 'incorrect_password', wp_authenticate( $this->user->user_login, self::PASSWORD )->get_error_code() );
		AccountStatus::Active->save( $this->user->ID );
		self::assertSame( 200, $this->try_password( $this->user->user_login )[0] );
		self::get( RoleAssignmentRepository::class )->save( $this->user, array() );
		self::assertSame( $wrong_password, $this->try_password( $this->user->user_login ) );
	}

	public function test_a_role_that_is_over_does_not_count(): void {
		self::get( RoleAssignmentRepository::class )->save( $this->user, array( new RoleAssignment( 'reporter', ScopeType::Own, array(), gmdate( 'Y-m-d H:i:s', time() - 60 ) ) ) );
		self::assertSame( 401, $this->try_password( $this->user->user_login )[0] );
	}

	/**
	 * The slow part is the password hash. Counting it is exact, while the time
	 * depends on what else the computer does.
	 */
	public function test_the_time_does_not_tell_who_has_an_account(): void {
		foreach ( array( $this->user->user_login, $this->user->user_email, 'nobody_has_this_name', 'nobody@example.org' ) as $name ) {
			$count = 0;
			$add   = static function ( mixed $value ) use ( &$count ): mixed {
				++$count;
				return $value;
			};
			add_filter( 'wp_hash_password_algorithm', $add );
			add_filter( 'check_password', $add );
			$this->try_password( $name, 'wrong' );
			remove_filter( 'wp_hash_password_algorithm', $add );
			remove_filter( 'check_password', $add );
			self::assertSame( 1, $count, $name );
		}
	}

	public function test_five_wrong_passwords_lock_the_account_here_and_in_wordpress(): void {
		for ( $try = 1; $try <= 3; $try++ ) {
			self::assertSame( 401, $this->try_password( $this->user->user_login, 'wrong' )[0] );
		}
		for ( $try = 1; $try <= 2; $try++ ) {
			self::assertSame( 'incorrect_password', wp_authenticate( $this->user->user_login, 'wrong' )->get_error_code() );
		}
		// The right password does not help now, and the answer says when.
		list( $status, $answer ) = $this->try_password( $this->user->user_login );
		self::assertSame( array( 429, 'account_locked' ), array( $status, $answer['code'] ) );
		self::assertGreaterThan( 0, $answer['retry_after'] );
		self::assertSame( 'pressylo_account_locked', wp_authenticate( $this->user->user_login, self::PASSWORD )->get_error_code() );
		self::assertCount( 1, array_keys( array_column( self::read_rows( 'audit_log_entries' ), 'action' ), 'wordpress.lock_account', true ) ); // phpcs:ignore WordPress.WP.CapitalPDangit.MisspelledInText -- Name of an action.
		// Somebody who does not exist is locked in the same way.
		for ( $try = 1; $try <= 5; $try++ ) {
			$this->try_password( 'nobody_has_this_name', 'wrong' );
		}
		self::assertSame( 429, $this->try_password( 'nobody_has_this_name', 'wrong' )[0] );
	}

	public function test_a_lock_does_not_tell_which_name_and_address_belong_together(): void {
		for ( $try = 1; $try <= 6; $try++ ) {
			$this->try_password( $this->user->user_login, 'wrong' );
		}
		self::assertSame( 429, $this->try_password( $this->user->user_login, 'wrong' )[0] );
		// Locked as well, but it sounds like a wrong password.
		self::assertSame( 401, $this->try_password( $this->user->user_email )[0] );
	}

	/**
	 * XML-RPC can ask for several people in one request.
	 */
	public function test_an_application_password_opens_the_door_for_nobody_else(): void {
		$other = $this->create_person( 'reporter' );
		do_action( 'application_password_did_authenticate', $other, array() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- An action of WordPress.
		$sign_in = self::get( SignIn::class );
		self::assertSame( $other, $sign_in->check_wordpress_sign_in( $other, $other->user_login ) );
		AccountStatus::Suspended->save( $this->user->ID );
		self::assertInstanceOf( WP_Error::class, $sign_in->check_wordpress_sign_in( $this->user, $this->user->user_login ) );
		AccountStatus::Active->save( $this->user->ID );
		for ( $try = 1; $try <= 6; $try++ ) {
			$answer = wp_authenticate( $this->user->user_login, 'wrong' );
		}
		self::assertSame( 'pressylo_account_locked', $answer->get_error_code() );
		$sign_in->remember_program( 0 );
	}

	public function test_only_cloudflare_may_name_the_visitor(): void {
		$old                              = $_SERVER['REMOTE_ADDR'] ?? null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Put back as it was.
		$_SERVER['HTTP_CF_CONNECTING_IP'] = '192.0.2.55';
		foreach (
			array(
				'203.0.113.7'  => '203.0.113.7',
				'172.70.1.2'   => '192.0.2.55',
				'172.80.1.2'   => '172.80.1.2',
				'2606:4700::1' => '192.0.2.55',
				'2606:4800::1' => '2606:4800::1',
			) as $connection => $expected
		) {
			$_SERVER['REMOTE_ADDR'] = $connection;
			self::assertSame( $expected, VisitorAddress::read() );
		}
		unset( $_SERVER['HTTP_CF_CONNECTING_IP'] );
		$_SERVER['REMOTE_ADDR'] = $old;
	}

	public function test_another_address_is_not_locked_out(): void {
		$address                = $_SERVER['REMOTE_ADDR'] ?? null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Put back as it was.
		$_SERVER['REMOTE_ADDR'] = '203.0.113.7';
		for ( $try = 1; $try <= 6; $try++ ) {
			$this->try_password( $this->user->user_login, 'wrong' );
		}
		self::assertSame( 429, $this->try_password( $this->user->user_login )[0] );
		// A header that anyone can write changes nothing.
		$_SERVER['HTTP_X_FORWARDED_FOR'] = '192.0.2.55';
		self::assertSame( 429, $this->try_password( $this->user->user_login )[0] );
		unset( $_SERVER['HTTP_X_FORWARDED_FOR'] );
		$_SERVER['REMOTE_ADDR'] = '198.51.100.9';
		self::assertSame( 200, $this->try_password( $this->user->user_login )[0] );
		$_SERVER['REMOTE_ADDR'] = $address;
	}

	public function test_an_office_can_sign_in_but_an_attacker_cannot_try_all_accounts(): void {
		$limiter = self::get( SignInLimiter::class );
		for ( $number = 0; $number < 400; $number++ ) {
			self::assertSame( 0, $limiter->count( "user:{$number}", '203.0.113.7' ) );
			$limiter->forget( "user:{$number}", '203.0.113.7' );
		}
		$allowed = 0;
		for ( $number = 1000; $number < 1310; $number++ ) {
			$allowed += 0 === $limiter->count( "user:{$number}", '198.51.100.9' ) ? 1 : 0;
		}
		self::assertLessThan( 310, $allowed );
	}

	public function test_requests_of_other_websites_are_refused(): void {
		$input = array(
			'identifier' => $this->user->user_login,
			'password'   => self::PASSWORD,
		);
		self::assertSame( 403, $this->post( 'sign-in', $input, 'https://evil.example' )[0] );
		self::assertSame( 403, $this->post( 'sign-in', $input, '' )[0] );
		self::assertSame( 0, $this->count_sessions() );
	}

	public function test_another_security_plugin_can_refuse(): void {
		$refuse = static fn(): WP_Error => new WP_Error( 'blocked', 'Blocked by another plugin.' );
		add_filter( 'authenticate', $refuse, 50 );
		self::assertSame( 401, $this->try_password( $this->user->user_login )[0] );
		remove_filter( 'authenticate', $refuse, 50 );
	}

	public function test_a_second_step_is_asked_and_no_code_works_twice(): void {
		list( $secret, $recovery_codes ) = $this->add_app();
		self::assertCount( 10, $recovery_codes );
		self::assertStringNotContainsString( $secret, (string) wp_json_encode( self::read_rows( 'two_factor_methods' ) ) );
		$first = $this->try_password( $this->user->user_login )[1];
		self::assertSame( 'second_step', $first['status'] );
		self::assertContains( 'authenticator_app', $first['methods'] );
		$input = array(
			'token'  => $first['token'],
			'method' => 'authenticator_app',
			'code'   => '000000',
		);
		self::assertSame( array( 400, 'wrong_code' ), array( $this->post( 'sign-in/second-step', $input )[0], $this->post( 'sign-in/second-step', $input )[1]['code'] ) );
		$input['code'] = TimeBasedCode::create_code( $secret, intdiv( time(), 30 ) );
		self::assertSame( 'signed_in', $this->post( 'sign-in/second-step', $input )[1]['status'] );
		// Neither the token nor the code works again.
		self::assertSame( 401, $this->post( 'sign-in/second-step', $input )[0] );
		$input['token'] = $this->try_password( $this->user->user_login )[1]['token'];
		self::assertSame( 'wrong_code', $this->post( 'sign-in/second-step', $input )[1]['code'] );
		// Each recovery code works once.
		$input['method'] = 'recovery_code';
		$input['code']   = $recovery_codes[0];
		self::assertSame( 200, $this->post( 'sign-in/second-step', $input )[0] );
		$input['token'] = $this->try_password( $this->user->user_login )[1]['token'];
		self::assertSame( 'wrong_code', $this->post( 'sign-in/second-step', $input )[1]['code'] );
	}

	public function test_codes_cannot_be_guessed(): void {
		$this->add_app();
		$input = array(
			'token'  => $this->try_password( $this->user->user_login )[1]['token'],
			'method' => 'authenticator_app',
			'code'   => '000000',
		);
		for ( $try = 1; $try <= 5; $try++ ) {
			$this->post( 'sign-in/second-step', $input );
		}
		self::assertSame( 429, $this->post( 'sign-in/second-step', $input )[0] );
	}

	public function test_wordpress_is_no_way_around_the_second_step(): void {
		$this->add_app();
		self::assertSame( 'pressylo_second_step', wp_authenticate( $this->user->user_login, self::PASSWORD )->get_error_code() );
		self::assertSame( 'incorrect_password', wp_authenticate( $this->user->user_login, 'wrong' )->get_error_code() );
		// A session that some other plugin has started without it.
		$this->open_session( $this->user );
		self::assertSame( 'second_step_required', $this->run_refused( 'accounts.list_own_sessions' )->error_code );
	}

	public function test_a_code_by_email(): void {
		$this->open_session( $this->user );
		$this->run_action( 'accounts.add_second_step', array( 'method' => 'email_code' ) );
		$read_code = fn(): string => 1 === preg_match( '/\b(\d{6})\b/', (string) end( $this->emails )['message'], $found ) ? $found[1] : '';
		$this->run_action(
			'accounts.confirm_second_step',
			array(
				'method' => 'email_code',
				'code'   => $read_code(),
			)
		);
		$this->sign_out();
		$token = $this->try_password( $this->user->user_login )[1]['token'];
		self::assertSame( 200, $this->post( 'sign-in/email-code', array( 'token' => $token ) )[0] );
		self::assertSame( $this->user->user_email, end( $this->emails )['to'] );
		$input = array(
			'token'  => $token,
			'method' => 'email_code',
			'code'   => strtr( $read_code(), array( '0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯' ) ), // phpcs:ignore WordPress.Arrays, Universal.Arrays, NormalizedArrays -- Bangla digits in one line.
		);
		self::assertSame( 200, $this->post( 'sign-in/second-step', $input )[0] );
	}

	public function test_a_passkey_replaces_both_steps(): void {
		$device = new SoftwarePasskey();
		$this->open_session( $this->user );
		$options = $this->run_action( 'accounts.start_passkey' )['options'];
		$id      = $this->run_action( 'accounts.add_passkey', array( 'name' => 'My phone' ) + $device->register( $options['challenge'] ) )['id'];
		$this->run_action(
			'accounts.rename_passkey',
			array(
				'id'   => $id,
				'name' => 'Old phone',
			)
		);
		self::assertSame( 'Old phone', $this->run_action( 'accounts.get_own_account' )['passkeys'][0]['name'] );
		$this->sign_out();
		$challenge = $this->post( 'sign-in/passkey-challenge', array() )[1]['options']['challenge'];
		self::assertSame( 400, $this->post( 'sign-in/passkey', $device->sign_in( $challenge, 'https://evil.example' ) )[0] );
		$challenge = $this->post( 'sign-in/passkey-challenge', array() )[1]['options']['challenge'];
		$answer    = $device->sign_in( $challenge );
		self::assertSame( array( 200, array( 'status' => 'signed_in' ) ), $this->post( 'sign-in/passkey', $answer ) );
		// The same answer is worth nothing a second time.
		self::assertSame( 400, $this->post( 'sign-in/passkey', $answer )[0] );
	}

	public function test_who_needs_a_second_step_can_only_set_it_up(): void {
		$this->set_security( array( 'second_step_for' => 'all_staff' ) );
		$this->open_session( $this->user );
		self::assertSame( 'second_step_setup_required', $this->run_refused( 'accounts.list_own_sessions' )->error_code );
		self::assertTrue( $this->run_action( 'accounts.get_own_account' )['must_set_up_second_step'] );
		self::assertFalse( wp_is_application_passwords_available_for_user( $this->user ) );
		$this->add_app();
		self::assertTrue( apply_filters( 'wp_is_application_passwords_available_for_user', true, $this->user ) );
		// The last one stays, because the role needs it.
		$this->open_session( $this->user, true );
		self::assertSame( 'second_step_needed', $this->run_refused( 'accounts.remove_second_step', array( 'method' => 'authenticator_app' ) )->error_code );
	}

	public function test_dangerous_things_need_a_second_look(): void {
		$this->open_session( $this->user );
		$this->change_session( array( 'confirmed_at' => time() - 700 ) );
		self::assertSame( 'step_up_required', $this->run_refused( 'accounts.add_second_step', array( 'method' => 'authenticator_app' ) )->error_code );
		self::assertSame( 'wrong_password', $this->run_refused( 'accounts.confirm_identity', array( 'proof' => 'wrong' ) )->error_code );
		$this->run_action( 'accounts.confirm_identity', array( 'proof' => self::PASSWORD ) );
		self::assertNotSame( '', $this->run_action( 'accounts.add_second_step', array( 'method' => 'authenticator_app' ) )['secret'] );
		// Wrong tries stay counted.
		for ( $try = 1; $try <= 5; $try++ ) {
			self::assertSame( 'wrong_password', $this->run_refused( 'accounts.confirm_identity', array( 'proof' => 'wrong' ) )->error_code );
		}
		self::assertSame( 429, $this->run_refused( 'accounts.confirm_identity', array( 'proof' => self::PASSWORD ) )->http_status );
	}

	public function test_a_new_password_ends_other_sessions(): void {
		$this->open_session( $this->user );
		$this->open_session( $this->user );
		self::assertSame( 2, $this->count_sessions() );
		self::assertSame( 'invalid_input', $this->run_refused( 'accounts.change_own_password', array( 'password' => 'short' ) )->error_code );
		$this->run_action( 'accounts.change_own_password', array( 'password' => 'Blue rivers under 7 bridges' ) );
		self::assertSame( 1, $this->count_sessions() );
		$this->sign_out();
		self::assertSame( 401, $this->try_password( $this->user->user_login )[0] );
		self::assertSame( 200, $this->try_password( $this->user->user_login, 'Blue rivers under 7 bridges' )[0] );
	}

	public function test_sessions_can_be_seen_and_ended(): void {
		$this->open_session( $this->user );
		$first = UserSession::find_current();
		$this->open_session( $this->user );
		$sessions = $this->run_action( 'accounts.list_own_sessions' )['items'];
		self::assertCount( 2, $sessions );
		self::assertCount( 1, array_filter( array_column( $sessions, 'is_current' ) ) );
		self::assertStringNotContainsString( wp_get_session_token(), (string) wp_json_encode( $sessions ) );
		$this->run_action( 'accounts.end_own_session', array( 'session' => $first->id ?? '' ) );
		self::assertSame( 1, $this->count_sessions() );
		$this->open_session( $this->user );
		$this->run_action( 'accounts.end_other_sessions' );
		self::assertSame( 1, $this->count_sessions() );
		$this->run_action( 'accounts.end_own_session', array( 'session' => 'current' ) );
		self::assertSame( 0, $this->count_sessions() );
	}

	public function test_a_session_that_was_idle_for_too_long_ends(): void {
		$this->set_security( array( 'idle_hours' => 1 ) );
		$this->open_session( $this->user );
		self::assertSame( 200, $this->request( 'GET', 'accounts/get-own-account' )->get_status() );
		$this->change_session( array( 'last_active_at' => time() - 3700 ) );
		self::assertSame( 401, $this->request( 'GET', 'accounts/get-own-account' )->get_status() );
		self::assertSame( 0, $this->count_sessions() );
	}

	public function test_the_staff_can_be_kept_out_of_wp_admin(): void {
		$settings = self::get( SecuritySettings::class );
		$reporter = $this->create_person( 'reporter' );
		$admin    = get_userdata( 1 );
		self::assertInstanceOf( WP_User::class, $admin );
		self::assertFalse( $settings->is_only_for_newsroom( $reporter ) );
		$this->set_security( array( 'only_newsroom' => true ) );
		self::assertTrue( $settings->is_only_for_newsroom( $reporter ) );
		self::assertFalse( $settings->is_only_for_newsroom( $admin ) );
		self::assertFalse( $settings->is_only_for_newsroom( $this->create_person( 'reader' ) ) );
	}

	public function test_a_lost_password_tells_nothing_to_strangers(): void {
		$known   = $this->post( 'sign-in/password-reset', array( 'identifier' => $this->user->user_email ) );
		$unknown = $this->post( 'sign-in/password-reset', array( 'identifier' => 'nobody@example.org' ) );
		self::assertSame( array( 200, array( 'status' => 'done' ) ), $known );
		self::assertSame( $known, $unknown );
		self::assertCount( 2, self::read_rows( 'background_jobs' ) );
		$this->run_jobs();
		self::assertSame( array( $this->user->user_email ), array_column( $this->emails, 'to' ) );
		self::assertSame( 1, preg_match( '/new-password#token=([^"&\s<]+)/', (string) $this->emails[0]['message'], $found ) );
		$this->open_session( $this->user );
		$token = $found[1];
		$save  = fn( string $password, string $key ): array => $this->post(
			'sign-in/new-password',
			array(
				'token'    => $key,
				'password' => $password,
			)
		);
		self::assertSame( 400, $save( 'password1234', $token )[0] );
		self::assertSame( 410, $save( 'Seven boats on a red river', $token . 'x' )[0] );
		self::assertSame( 200, $save( 'Seven boats on a red river', $token )[0] );
		self::assertSame( 0, $this->count_sessions() );
		self::assertSame( 410, $save( 'Eight boats on a red river', $token )[0] );
		self::assertSame( 401, $this->try_password( $this->user->user_login )[0] );
		self::assertSame( 200, $this->try_password( $this->user->user_login, 'Seven boats on a red river' )[0] );
	}
}
