<?php
/**
 * Recognises AI apps by their token.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Mcp;

use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Limits\RateLimiter;
use Pressylo\Platform\Rest\RequestCaller;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A token works only for the one address of the server. For every other route it
 * is nothing.
 */
final class AiAppSignIn {

	private const WRONG_TOKENS = 30;

	/**
	 * The connection of this request.
	 *
	 * @var array<string, mixed>|null
	 */
	private ?array $connection = null;

	/**
	 * What is needed.
	 *
	 * @param McpConnections $connections Recognises tokens.
	 * @param RequestCaller  $caller      Remembers the app.
	 * @param RateLimiter    $limiter     Stops guessing and too many calls.
	 */
	public function __construct(
		private readonly McpConnections $connections,
		private readonly RequestCaller $caller,
		private readonly RateLimiter $limiter,
	) {
	}

	/**
	 * Looks at each request before its route, after the keys of programs.
	 */
	public function register(): void {
		add_filter( 'rest_pre_dispatch', fn( mixed $result, WP_REST_Server $server, WP_REST_Request $request ): mixed => $result ?? $this->open( $request ), 1, 3 );
		add_filter(
			'rest_request_after_callbacks',
			function ( mixed $response ): mixed {
				$this->close();
				return $response;
			},
			PHP_INT_MAX
		);
		add_filter(
			'rest_post_dispatch',
			static function ( mixed $response, WP_REST_Server $server, WP_REST_Request $request ): mixed {
				if ( $response instanceof WP_REST_Response && 401 === $response->get_status() && self::is_server( $request->get_route() ) ) {
					// This is how an app learns where the person signs in.
					$response->header( 'WWW-Authenticate', sprintf( 'Bearer %sresource_metadata="%s", scope="%s"', '' === (string) $request->get_header( 'authorization' ) ? '' : 'error="invalid_token", ', AiAppAddresses::get_url( '/server' ), AiAppAddresses::SCOPE ) );
				}
				return $response;
			},
			10,
			3
		);
	}

	/**
	 * The connection that asks now.
	 *
	 * @return array<string, mixed>|null
	 */
	public function get_connection(): ?array {
		return $this->connection;
	}

	/**
	 * Recognises the app.
	 *
	 * @param WP_REST_Request<array<string, mixed>> $request The request.
	 * @return WP_Error|null Null when WordPress may go on.
	 */
	private function open( WP_REST_Request $request ): ?WP_Error {
		$this->close();
		if ( ! self::is_server( $request->get_route() ) ) {
			return null;
		}
		$found = 1 === preg_match( '/^Bearer\s+([\w-]{20,200})$/iD', trim( (string) $request->get_header( 'authorization' ) ), $words ) ? $this->connections->recognise( $words[1] ) : null;
		if ( ! $found ) {
			$wait = $words ? $this->limiter->count( 'wrong_app_token:' . RateLimiter::get_connection( Actor::for_visitor()->address ), self::WRONG_TOKENS, 5 * MINUTE_IN_SECONDS ) : 0;
			return $wait > 0 ? self::refuse( $wait ) : new WP_Error( 'sign_in_required', __( 'Please connect this app with the Newsroom first.', 'pressylo' ), array( 'status' => 401 ) );
		}
		list( $actor, $connection ) = $found;
		$wait                       = $this->limiter->count( "ai_app_calls:{$connection['id']}", RateLimiter::API_CALLS_PER_MINUTE, MINUTE_IN_SECONDS );
		if ( $wait > 0 ) {
			return self::refuse( $wait );
		}
		// WordPress asks for the rights of this person while it saves.
		wp_set_current_user( $actor->user_id );
		$this->caller->set_program( $actor );
		$this->connection = $connection;
		return null;
	}

	/**
	 * The request is over.
	 */
	private function close(): void {
		if ( null !== $this->connection ) {
			$this->connection = null;
			$this->caller->set_program( null );
			wp_set_current_user( 0 );
		}
	}

	/**
	 * Whether a route is the server for AI apps.
	 *
	 * @param string $route A route.
	 */
	private static function is_server( string $route ): bool {
		return '/' . AiAppAddresses::REST_NAMESPACE . '/' . AiAppAddresses::ROUTE === untrailingslashit( $route );
	}

	/**
	 * Too many calls.
	 *
	 * @param int $seconds How long to wait.
	 */
	private static function refuse( int $seconds ): WP_Error {
		/* translators: %d: a number of seconds. */
		return new WP_Error( 'too_many_requests', sprintf( __( 'Too many calls. Please wait %d seconds.', 'pressylo' ), $seconds ), array( 'status' => 429 ) );
	}
}
