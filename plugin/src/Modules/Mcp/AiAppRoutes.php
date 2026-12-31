<?php
/**
 * Routes for connecting AI apps.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Mcp;

use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Limits\RateLimiter;
use Pressylo\Platform\Newsroom\NewsroomAddress;
use Pressylo\Platform\Rest\ActionRoutes;
use WP_REST_Request;
use WP_REST_Response;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The part of OAuth 2.1 that apps need: what we can do, the way to the page
 * where the person decides, and tokens.
 */
final class AiAppRoutes {

	private const CALLS = 30;

	/**
	 * What is needed.
	 *
	 * @param AiApps          $apps        Knows apps.
	 * @param AiAppRequests   $requests    Apps that wait.
	 * @param McpConnections  $connections Gives tokens.
	 * @param NewsroomAddress $newsroom    Where the person decides.
	 * @param RateLimiter     $limiter     Stops guessing.
	 */
	public function __construct(
		private readonly AiApps $apps,
		private readonly AiAppRequests $requests,
		private readonly McpConnections $connections,
		private readonly NewsroomAddress $newsroom,
		private readonly RateLimiter $limiter,
	) {
	}

	/**
	 * Adds the routes. Everybody may ask, because nobody is signed in yet.
	 */
	public function register(): void {
		$this->add( '/server', 'GET', static fn(): WP_REST_Response => self::answer( AiAppAddresses::describe_server() ) );
		$this->add( '/\.well-known/openid-configuration', 'GET', static fn(): WP_REST_Response => self::answer( AiAppAddresses::describe_sign_in() ) );
		$this->add( '/\.well-known/oauth-authorization-server', 'GET', static fn(): WP_REST_Response => self::answer( AiAppAddresses::describe_sign_in() ) );
		$this->add( '/keys', 'GET', static fn(): WP_REST_Response => self::answer( array( 'keys' => array() ) ) );
		$this->add( '/register', 'POST', $this->register_app( ... ) );
		$this->add( '/authorize', 'GET', $this->open_page( ... ) );
		$this->add( '/token', 'POST', $this->give_tokens( ... ) );
	}

	/**
	 * Adds one route.
	 *
	 * @param non-falsy-string                                                  $route  Its path.
	 * @param string                                                            $method GET or POST.
	 * @param callable(WP_REST_Request<array<string, mixed>>): WP_REST_Response $work   Makes the answer.
	 */
	private function add( string $route, string $method, callable $work ): void {
		register_rest_route(
			ActionRoutes::REST_NAMESPACE,
			AiAppAddresses::BASE . $route,
			array(
				'methods'             => $method,
				'permission_callback' => '__return_true', // Public endpoint: sign-in of AI apps, limited and checked inside.
				'callback'            => function ( WP_REST_Request $request ) use ( $route, $work ): WP_REST_Response {
					$wait = $this->limiter->count( "ai_app{$route}:" . RateLimiter::get_connection( Actor::for_visitor()->address ), self::CALLS, MINUTE_IN_SECONDS );
					return $wait > 0 ? self::answer( array( 'error' => 'temporarily_unavailable' ), 429, array( 'Retry-After' => (string) $wait ) ) : $work( $request );
				},
			)
		);
	}

	/**
	 * An app describes itself.
	 *
	 * @param WP_REST_Request<array<string, mixed>> $request The request.
	 */
	private function register_app( WP_REST_Request $request ): WP_REST_Response {
		$app = $this->apps->add( (array) $request->get_json_params() );
		return $app ? self::answer(
			array(
				'client_id'                  => $app->id,
				'client_name'                => $app->name,
				'redirect_uris'              => $app->redirect_uris,
				'grant_types'                => array( 'authorization_code', 'refresh_token' ),
				'response_types'             => array( 'code' ),
				'token_endpoint_auth_method' => 'none',
			),
			201
		) : self::answer( array( 'error' => 'invalid_redirect_uri' ), 400 );
	}

	/**
	 * Sends the person to the page of the Newsroom.
	 *
	 * @param WP_REST_Request<array<string, mixed>> $request The request.
	 */
	private function open_page( WP_REST_Request $request ): WP_REST_Response {
		return self::answer( array(), 302, array( 'Location' => $this->newsroom->get_url( 'connect-app/' . $this->requests->add( $request->get_query_params() ) ) ) );
	}

	/**
	 * Gives tokens.
	 *
	 * @param WP_REST_Request<array<string, mixed>> $request The request.
	 */
	private function give_tokens( WP_REST_Request $request ): WP_REST_Response {
		$input = array_filter( $request->get_body_params(), is_string( ... ) );
		$get   = static fn( string $name ): string => $input[ $name ] ?? '';
		$kind  = $get( 'grant_type' );
		if ( ! in_array( $kind, array( 'authorization_code', 'refresh_token' ), true ) ) {
			return self::answer( array( 'error' => 'unsupported_grant_type' ), 400 );
		}
		if ( ! in_array( untrailingslashit( $get( 'resource' ) ), array( '', AiAppAddresses::get_server_url() ), true ) ) {
			return self::answer( array( 'error' => 'invalid_target' ), 400 );
		}
		$tokens = 'refresh_token' === $kind
			? $this->connections->renew( $get( 'refresh_token' ), $get( 'client_id' ) )
			: $this->connections->exchange_code( $get( 'code' ), $get( 'client_id' ), $get( 'redirect_uri' ), $get( 'code_verifier' ) );
		return $tokens ? self::answer(
			$tokens + array(
				'token_type' => 'Bearer',
				'scope'      => AiAppAddresses::SCOPE,
			)
		) : self::answer( array( 'error' => 'invalid_grant' ), 400 );
	}

	/**
	 * An answer that no cache keeps.
	 *
	 * @param array<string, mixed>  $data    What it says.
	 * @param int                   $status  Its number.
	 * @param array<string, string> $headers More headers.
	 * @phpstan-param int<100, 599> $status
	 */
	private static function answer( array $data, int $status = 200, array $headers = array() ): WP_REST_Response {
		return new WP_REST_Response( $data, $status, $headers + array( 'Cache-Control' => 'no-store' ) );
	}
}
