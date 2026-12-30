<?php
/**
 * Requests of programs with a key.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Api;

use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Limits\RateLimiter;
use Pressylo\Platform\Rest\ActionRoutes;
use Pressylo\Platform\Rest\RequestCaller;
use WP_Error;
use WP_REST_Request;
use WP_REST_Server;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A key works only for our own routes. For every other route of WordPress, for
 * several requests in one and for XML-RPC it is nothing.
 */
final class KeySignIn {

	private const WRONG_KEYS = 20;

	/**
	 * What is needed.
	 *
	 * @param ApiKeys       $keys    Recognises keys.
	 * @param RequestCaller $caller  Remembers the program.
	 * @param RateLimiter   $limiter Stops guessing.
	 */
	public function __construct(
		private readonly ApiKeys $keys,
		private readonly RequestCaller $caller,
		private readonly RateLimiter $limiter,
	) {
	}

	/**
	 * Looks at each request before its route.
	 */
	public function register(): void {
		add_filter( 'rest_pre_dispatch', fn( mixed $result, WP_REST_Server $server, WP_REST_Request $request ): mixed => $result ?? $this->open( $request ), 0, 3 );
		add_filter(
			'rest_request_after_callbacks',
			function ( mixed $response ): mixed {
				$this->close();
				return $response;
			},
			PHP_INT_MAX
		);
	}

	/**
	 * Recognises the program.
	 *
	 * @param WP_REST_Request<array<string, mixed>> $request The request.
	 * @return WP_Error|null Null when WordPress may go on.
	 */
	private function open( WP_REST_Request $request ): ?WP_Error {
		$this->close();
		$header = (string) $request->get_header( 'authorization' );
		if ( 1 !== preg_match( '/^Bearer\s+(' . ApiKeys::PREFIX . '[\w-]{20,100})$/iD', trim( $header ), $found ) || ! self::is_own_request( $request->get_route() ) ) {
			return null;
		}
		$address = Actor::for_visitor()->address;
		$bucket  = 'wrong_api_key:' . RateLimiter::get_connection( $address );
		$program = $this->keys->recognise( $found[1], $address );
		if ( ! $program ) {
			$wait = $this->limiter->count( $bucket, self::WRONG_KEYS, 5 * MINUTE_IN_SECONDS );
			return $wait > 0
				? new WP_Error( 'too_many_requests', __( 'Too many tries. Please wait a moment.', 'pressylo' ), array( 'status' => 429 ) )
				: new WP_Error( 'invalid_key', __( 'This key does not work. It may be wrong, ended, or not allowed from this address.', 'pressylo' ), array( 'status' => 401 ) );
		}
		// WordPress asks for the rights of this person while it saves.
		wp_set_current_user( $program->user_id );
		$this->caller->set_program( $program );
		return null;
	}

	/**
	 * The request is over.
	 */
	private function close(): void {
		if ( $this->caller->is_program() ) {
			$this->caller->set_program( null );
			wp_set_current_user( 0 );
		}
	}

	/**
	 * Whether the web request itself is for one of our routes, and not a list
	 * of several requests with one of them inside.
	 *
	 * @param string $route Route that WordPress looks at now.
	 */
	private static function is_own_request( string $route ): bool {
		$outer = $GLOBALS['wp']->query_vars['rest_route'] ?? '';
		return str_starts_with( $route, '/' . ActionRoutes::REST_NAMESPACE . '/' ) && is_string( $outer ) && untrailingslashit( $outer ) === untrailingslashit( $route );
	}
}
