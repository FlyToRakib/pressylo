<?php
/**
 * Gives each action a REST route.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Rest;

use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\Surface;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\ActionRunner;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The route only translates. All checks are in the action runner.
 */
final class ActionRoutes {

	public const REST_NAMESPACE = 'pressylo/v1';

	private const MOST_BODY_LENGTH = MB_IN_BYTES;

	/**
	 * Names of actions whose routes WordPress knows.
	 *
	 * @var array<string, true>
	 */
	private array $added = array();

	/**
	 * The server that knows them. Another one begins without routes.
	 *
	 * @var WP_REST_Server|null
	 */
	private ?WP_REST_Server $server = null;

	/**
	 * What is needed.
	 *
	 * @param ExtensionRegistries $registries All actions.
	 * @param ActionRunner        $runner     Runs them.
	 */
	public function __construct(
		private readonly ExtensionRegistries $registries,
		private readonly ActionRunner $runner,
	) {
	}

	/**
	 * Waits for requests. There are several hundred routes, so only the one that
	 * a request means is added, just before WordPress looks for it.
	 */
	public function register(): void {
		add_filter(
			'rest_pre_dispatch',
			function ( mixed $result, WP_REST_Server $server, WP_REST_Request $request ): mixed {
				$this->add_for( $request );
				return $result;
			},
			1,
			3
		);
	}

	/**
	 * Adds the route that a request means.
	 *
	 * @param WP_REST_Request<array<string, mixed>> $request The request.
	 */
	private function add_for( WP_REST_Request $request ): void {
		$path = untrailingslashit( $request->get_route() );
		if ( in_array( $path, array( '', '/' . self::REST_NAMESPACE ), true ) ) {
			// Somebody asks which routes there are.
			$this->add( ...array_values( $this->registries->actions->get_all() ) );
			return;
		}
		if ( 1 === preg_match( '~^/' . self::REST_NAMESPACE . '/([a-z-]+)/([a-z-]+)$~D', $path, $found ) ) {
			$action = $this->registries->actions->find( strtr( "{$found[1]}.{$found[2]}", '-', '_' ) );
			if ( $action ) {
				$this->add( $action );
			}
		}
	}

	/**
	 * Tells WordPress about routes, each once.
	 *
	 * @param Action ...$actions Their actions.
	 */
	private function add( Action ...$actions ): void {
		$server = rest_get_server();
		if ( $server !== $this->server ) {
			$this->server = $server;
			$this->added  = array();
		}
		foreach ( $actions as $action ) {
			$definition = $action->get_definition();
			if ( isset( $this->added[ $definition->name ] ) ) {
				continue;
			}
			$this->added[ $definition->name ] = true;
			register_rest_route(
				self::REST_NAMESPACE,
				$definition->get_route(),
				array(
					'methods'             => $definition->get_http_method(),
					'permission_callback' => fn(): bool|WP_Error => $this->check_permission( $action ),
					'callback'            => fn( WP_REST_Request $request ): WP_REST_Response => $this->answer( $action, $request ),
				)
			);
		}
	}

	/**
	 * Refuses strangers before anything is read.
	 *
	 * @param Action $action The action.
	 */
	private function check_permission( Action $action ): bool|WP_Error {
		if ( $this->runner->is_available( $action, Actor::from_request( Surface::Newsroom ) ) ) {
			return true;
		}
		return is_user_logged_in()
			? new WP_Error( 'permission_denied', __( 'You do not have permission to do this.', 'pressylo' ), array( 'status' => 403 ) )
			: new WP_Error( 'sign_in_required', __( 'Please sign in.', 'pressylo' ), array( 'status' => 401 ) );
	}

	/**
	 * Runs the action and writes the answer.
	 *
	 * @param Action                                $action  The action.
	 * @param WP_REST_Request<array<string, mixed>> $request The request.
	 * @throws ActionException Never leaves this function: it becomes the answer.
	 */
	private function answer( Action $action, WP_REST_Request $request ): WP_REST_Response {
		$idempotency_key = (string) $request->get_header( 'idempotency_key' );
		try {
			if ( strlen( (string) $request->get_body() ) > self::MOST_BODY_LENGTH || strlen( $idempotency_key ) > 100 ) {
				throw new ActionException( 'too_large', esc_html__( 'This is too much data for one request.', 'pressylo' ), 413 );
			}
			$response = new WP_REST_Response( $this->runner->run( $action->get_key(), self::read_input( $request ), Actor::from_request( Surface::Newsroom ), $idempotency_key ) );
		} catch ( ActionException $error ) {
			$response = self::create_error( $error );
		}
		return self::protect( $response );
	}

	/**
	 * An answer is never stored, shown as a page or found by search engines.
	 *
	 * @param WP_REST_Response $response The answer.
	 */
	public static function protect( WP_REST_Response $response ): WP_REST_Response {
		$response->header( 'Cache-Control', 'no-store, private' );
		$response->header( 'X-Content-Type-Options', 'nosniff' );
		$response->header( 'X-Robots-Tag', 'noindex' );
		$response->header( 'Referrer-Policy', 'no-referrer' );
		$response->header( 'Content-Security-Policy', "default-src 'none'; frame-ancestors 'none'" );
		return $response;
	}

	/**
	 * The answer for a refused request: code, message, field_errors, reference.
	 *
	 * @param ActionException $error The refusal.
	 */
	public static function create_error( ActionException $error ): WP_REST_Response {
		$response = new WP_REST_Response(
			array(
				'code'    => $error->error_code,
				'message' => self::decode( $error->getMessage() ),
			) + (array) self::decode( $error->details ),
			max( 400, min( 599, $error->http_status ) )
		);
		if ( isset( $error->details['retry_after'] ) ) {
			$response->header( 'Retry-After', (string) $error->details['retry_after'] );
		}
		return $response;
	}

	/**
	 * Texts of exceptions are escaped for HTML. The app escapes everything
	 * itself, so people would see "&quot;".
	 *
	 * @param mixed $value Text or other values.
	 */
	private static function decode( mixed $value ): mixed {
		return match ( true ) {
			is_array( $value )  => array_map( self::decode( ... ), $value ),
			is_string( $value ) => wp_specialchars_decode( $value, ENT_QUOTES ),
			default             => $value,
		};
	}

	/**
	 * Fields of the address when reading, otherwise of the body.
	 *
	 * @param WP_REST_Request<array<string, mixed>> $request The request.
	 * @return array<string, mixed>
	 */
	private static function read_input( WP_REST_Request $request ): array {
		$input = 'GET' === $request->get_method() ? $request->get_query_params() : ( $request->get_json_params() ?? $request->get_body_params() );
		// WordPress adds these itself: address without nice links, nonce, and language.
		return array_diff_key( (array) $input, array_flip( array( 'rest_route', '_wpnonce', '_locale' ) ) );
	}
}
