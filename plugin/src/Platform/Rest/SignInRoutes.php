<?php
/**
 * Everything that works without signing in.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Rest;

use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\Policy;
use Pressylo\Platform\Accounts\NewPassword;
use Pressylo\Platform\Accounts\SendAccountEmailJob;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Actions\InputValidator;
use Pressylo\Platform\Auth\PasskeyChallenge;
use Pressylo\Platform\Auth\SignIn;
use Pressylo\Platform\Auth\SignInOrigin;
use Pressylo\Platform\Auth\TwoFactorMethodType;
use Pressylo\Platform\Errors\ErrorReporter;
use Pressylo\Platform\Jobs\JobRunner;
use Pressylo\Platform\Limits\RateLimiter;
use Throwable;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * All of them have a limit, accept requests only from our own pages, and never
 * tell whether an account exists.
 */
final class SignInRoutes {

	private const MOST_BODY_LENGTH      = 100 * KB_IN_BYTES;
	private const CHALLENGES_PER_MINUTE = 60;
	private const RESETS_PER_ADDRESS    = 20;
	private const RESETS_PER_NAME       = 3;

	/**
	 * What is needed.
	 *
	 * @param SignIn           $sign_in   Lets people in.
	 * @param PasskeyChallenge $passkeys  Passkeys.
	 * @param Policy           $policy    Who may come in.
	 * @param JobRunner        $jobs      Sends links for new passwords.
	 * @param NewPassword      $password  Saves a new password.
	 * @param RateLimiter      $limiter   Stops floods.
	 * @param InputValidator   $validator Checks the input.
	 * @param ErrorReporter    $errors    Remembers unexpected errors.
	 */
	public function __construct(
		private readonly SignIn $sign_in,
		private readonly PasskeyChallenge $passkeys,
		private readonly Policy $policy,
		private readonly JobRunner $jobs,
		private readonly NewPassword $password,
		private readonly RateLimiter $limiter,
		private readonly InputValidator $validator,
		private readonly ErrorReporter $errors,
	) {
	}

	/**
	 * Adds the routes.
	 */
	public function register(): void {
		$token = InputFields::text( 100, 1 );
		$stay  = array( 'default' => false ) + InputFields::flag();
		$this->add(
			'/sign-in',
			array(
				'identifier'    => InputFields::text( 190, 1 ),
				'password'      => InputFields::text( 4096, 1 ),
				'is_remembered' => $stay,
			),
			fn( array $input, Actor $visitor ): array => $this->sign_in->with_password( $input['identifier'], $input['password'], $input['is_remembered'], $visitor )
		);
		$this->add( '/sign-in/email-code', array( 'token' => $token ), fn( array $input ): array => $this->send_code( $input['token'] ) );
		$this->add(
			'/sign-in/second-step',
			array(
				'token'  => $token,
				'method' => InputFields::choice( array_column( TwoFactorMethodType::cases(), 'value' ) ),
				'code'   => InputFields::text( 20, 1 ),
			),
			fn( array $input ): array => $this->sign_in->with_second_step( $input['token'], TwoFactorMethodType::from( $input['method'] ), $input['code'] )
		);
		$this->add( '/sign-in/passkey-challenge', array(), fn( array $input, Actor $visitor ): array => $this->create_challenge( $visitor ) );
		$this->add(
			'/sign-in/passkey',
			array(
				'credential_id'      => InputFields::text( 1400, 1 ),
				'client_data_json'   => InputFields::text( 20000, 1 ),
				'authenticator_data' => InputFields::text( 20000, 1 ),
				'signature'          => InputFields::text( 2000, 1 ),
				'is_remembered'      => $stay,
			),
			fn( array $input ): array => $this->sign_in->with_passkey( $input, $input['is_remembered'] )
		);
		$this->add( '/sign-in/password-reset', array( 'identifier' => InputFields::text( 190, 1 ) ), fn( array $input, Actor $visitor ): array => $this->request_password( $input['identifier'], $visitor ) );
		$this->add(
			'/sign-in/new-password',
			array(
				'token'    => $token,
				'password' => InputFields::text( 4096, 1 ),
			),
			fn( array $input, Actor $visitor ): array => $this->save_password( $input['token'], $input['password'], $visitor )
		);
	}

	/**
	 * Adds one route.
	 *
	 * @param non-falsy-string                                            $route  Its path.
	 * @param array<string, array<string, mixed>>                         $fields Schema of the fields.
	 * @param callable(array<string, mixed>, Actor): array<string, mixed> $work   What it does.
	 */
	private function add( string $route, array $fields, callable $work ): void {
		$schema = InputFields::describe( $fields );
		register_rest_route(
			ActionRoutes::REST_NAMESPACE,
			$route,
			array(
				'methods'             => 'POST',
				'permission_callback' => self::check_origin( ... ),
				'callback'            => fn( WP_REST_Request $request ): WP_REST_Response => $this->answer( $route, $schema, $work, $request ),
			)
		);
	}

	/**
	 * Only our own pages may ask.
	 *
	 * @param WP_REST_Request<array<string, mixed>> $request The request.
	 */
	private static function check_origin( WP_REST_Request $request ): bool|WP_Error {
		return SignInOrigin::is_own( (string) $request->get_header( 'origin' ) ) && $request->is_json_content_type()
			? true
			: new WP_Error( 'wrong_origin', __( 'This only works on the pages of the Newsroom.', 'pressylo' ), array( 'status' => 403 ) );
	}

	/**
	 * Checks the input, does the work and writes the answer.
	 *
	 * @param string                                                      $route   Its path.
	 * @param array<string, mixed>                                        $schema  Schema of the input.
	 * @param callable(array<string, mixed>, Actor): array<string, mixed> $work    What it does.
	 * @param WP_REST_Request<array<string, mixed>>                       $request The request.
	 * @throws ActionException Never leaves this function: it becomes the answer.
	 */
	private function answer( string $route, array $schema, callable $work, WP_REST_Request $request ): WP_REST_Response {
		try {
			if ( strlen( (string) $request->get_body() ) > self::MOST_BODY_LENGTH ) {
				throw new ActionException( 'too_large', esc_html__( 'This is too much data for one request.', 'pressylo' ), 413 );
			}
			$response = new WP_REST_Response( $work( $this->validator->validate( (array) $request->get_json_params(), $schema ), Actor::for_visitor() ) );
		} catch ( ActionException $error ) {
			$response = ActionRoutes::create_error( $error );
		} catch ( Throwable $error ) {
			/* translators: %s: reference number of the error. */
			$response = ActionRoutes::create_error( new ActionException( 'unexpected_error', sprintf( __( 'Something went wrong. Reference: %s', 'pressylo' ), $this->errors->report( $error, $route ) ), 500 ) );
		}
		return ActionRoutes::protect( $response );
	}

	/**
	 * Sends the code of the second step.
	 *
	 * @param string $token From the first step.
	 * @return array{status: string}
	 */
	private function send_code( string $token ): array {
		$this->sign_in->send_code( $token );
		return array( 'status' => 'done' );
	}

	/**
	 * Starts a sign-in with a passkey.
	 *
	 * @param Actor $visitor Address of the visitor.
	 * @return array<string, mixed>
	 */
	private function create_challenge( Actor $visitor ): array {
		$this->count( 'passkey_challenge:' . RateLimiter::get_connection( $visitor->address ), self::CHALLENGES_PER_MINUTE, MINUTE_IN_SECONDS );
		return array( 'options' => $this->passkeys->create_for_sign_in() );
	}

	/**
	 * Sends a link for a new password. The work is the same whether there is
	 * such an account or not, so nobody can find out.
	 *
	 * @param string $identifier Username or email address.
	 * @param Actor  $visitor    Address of the visitor.
	 * @return array{status: string}
	 */
	private function request_password( string $identifier, Actor $visitor ): array {
		$this->count( 'password_reset:' . RateLimiter::get_connection( $visitor->address ), self::RESETS_PER_ADDRESS, HOUR_IN_SECONDS );
		$this->count( 'password_reset:' . strtolower( $identifier ), self::RESETS_PER_NAME, HOUR_IN_SECONDS );
		$user = SignIn::find_user( $identifier );
		if ( $user && $this->limiter->count( "password_reset_user:{$user->ID}", self::RESETS_PER_NAME, HOUR_IN_SECONDS ) > 0 ) {
			// Asked with the name and with the email address. The answer does not tell that both belong together.
			$user = null;
		}
		$this->jobs->add(
			SendAccountEmailJob::KEY,
			array(
				'kind'    => SendAccountEmailJob::PASSWORD_RESET,
				'user_id' => $user && $this->policy->may_enter( $user ) ? $user->ID : 0,
			),
			0,
			JobRunner::PRIORITY_URGENT
		);
		return array( 'status' => 'done' );
	}

	/**
	 * Saves the password that somebody has chosen with a link.
	 *
	 * @param string $token    From the link.
	 * @param string $password New password.
	 * @param Actor  $visitor  Address of the visitor.
	 * @return array{status: string}
	 */
	private function save_password( #[\SensitiveParameter] string $token, #[\SensitiveParameter] string $password, Actor $visitor ): array {
		$this->count( 'new_password:' . RateLimiter::get_connection( $visitor->address ), self::RESETS_PER_ADDRESS, HOUR_IN_SECONDS );
		$this->password->save( $token, $password, $visitor );
		return array( 'status' => 'done' );
	}

	/**
	 * Counts a request.
	 *
	 * @param string $bucket  What is counted.
	 * @param int    $most    How many are allowed.
	 * @param int    $seconds In which time.
	 * @throws ActionException When there were too many.
	 */
	private function count( string $bucket, int $most, int $seconds ): void {
		$wait_seconds = $this->limiter->count( $bucket, $most, $seconds );
		if ( $wait_seconds > 0 ) {
			throw ActionException::too_many_requests( (int) $wait_seconds );
		}
	}
}
