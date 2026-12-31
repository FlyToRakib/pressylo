<?php
/**
 * Address for messages of email services.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Mail;

use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Limits\RateLimiter;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * They tell which emails came back and who complained. Each service has an
 * address with a secret of its own. Those with a signature must sign, too.
 */
final class EmailEventRoute {

	public const REST_NAMESPACE = 'pressylo/v1';
	public const PATH           = '/public/email-events';

	private const MOST_BYTES = MB_IN_BYTES;
	private const MOST_WRONG = 20;

	/**
	 * What is needed.
	 *
	 * @param EmailAccounts              $accounts     Connected services.
	 * @param EmailProviders             $providers    All services.
	 * @param EmailSuppressionRepository $suppressions Addresses that get nothing.
	 * @param EmailLogEntryRepository    $log          The log.
	 * @param RateLimiter                $limiter      Stops guessing.
	 */
	public function __construct(
		private readonly EmailAccounts $accounts,
		private readonly EmailProviders $providers,
		private readonly EmailSuppressionRepository $suppressions,
		private readonly EmailLogEntryRepository $log,
		private readonly RateLimiter $limiter,
	) {
	}

	/**
	 * Adds the address.
	 */
	public function register(): void {
		register_rest_route(
			self::REST_NAMESPACE,
			self::PATH . '/(?P<provider>[a-z0-9_]{2,40})/(?P<secret>[a-z0-9]{40})',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => $this->answer( ... ),
				'permission_callback' => '__return_true', // Public endpoint: the secret in the address and the signature are checked inside.
				'args'                => array(
					'provider' => array( 'type' => 'string' ),
					'secret'   => array( 'type' => 'string' ),
				),
			)
		);
	}

	/**
	 * Takes a message.
	 *
	 * @param WP_REST_Request $request The message.
	 * @phpstan-param WP_REST_Request<array{provider: string, secret: string}> $request
	 */
	private function answer( WP_REST_Request $request ): WP_REST_Response {
		$params = $request->get_url_params();
		$key    = (string) $params['provider'];
		$saved  = $this->accounts->read( $key );
		$events = null;
		$body   = (string) $request->get_body();
		if ( $saved && hash_equals( $saved['secret'], (string) $params['secret'] ) && strlen( $body ) <= self::MOST_BYTES ) {
			$headers = array();
			foreach ( $request->get_headers() as $name => $values ) {
				$headers[ str_replace( '_', '-', $name ) ] = implode( ', ', $values );
			}
			try {
				$events = $this->providers->get( $key )->read_events( $headers, $body, $saved['keys'] );
			} catch ( MailFailure ) {
				// Then the service sends it again later.
				return new WP_REST_Response( null, 503 );
			}
		}
		if ( null === $events ) {
			$wait = $this->limiter->count( 'email_events:' . RateLimiter::get_connection( Actor::for_visitor()->address ), self::MOST_WRONG, HOUR_IN_SECONDS );
			return new WP_REST_Response( null, $wait > 0 ? 429 : 403 );
		}
		foreach ( $events as $event ) {
			if ( is_email( $event['address'] ) ) {
				$this->suppressions->add( $event['address'], 'bounce' === $event['kind'] ? EmailSuppressionRepository::BOUNCE : EmailSuppressionRepository::COMPLAINT );
				$this->log->mark_as_returned( $this->suppressions->get_hash( $event['address'] ) );
			}
		}
		return new WP_REST_Response( null, 200 );
	}
}
