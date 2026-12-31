<?php
/**
 * Addresses that mail programs call.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Newsletters;

use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * They have no form and no sign-in. A signature protects them.
 */
final class NewsletterRoutes {

	private const REST_NAMESPACE = 'pressylo/v1';
	private const LEAVE          = '/public/newsletter-leave';
	private const OPEN           = '/public/newsletter-open';

	/**
	 * What is needed.
	 *
	 * @param Subscribers               $subscribers Signing up and leaving.
	 * @param SubscriberLinks           $links       Checks links.
	 * @param NewsletterIssueRepository $issues      Counts.
	 */
	public function __construct(
		private readonly Subscribers $subscribers,
		private readonly SubscriberLinks $links,
		private readonly NewsletterIssueRepository $issues,
	) {
	}

	/**
	 * Adds the addresses.
	 */
	public function register(): void {
		$token = array( 'token' => array( 'type' => 'string' ) );
		register_rest_route(
			self::REST_NAMESPACE,
			self::LEAVE . '/(?P<token>[0-9a-f-]{40,90})',
			array(
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => $this->leave( ... ),
					'permission_callback' => '__return_true', // Public endpoint: the token belongs to one reader.
					'args'                => $token,
				),
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => $this->show_page( ... ),
					'permission_callback' => '__return_true', // Public endpoint: the token belongs to one reader.
					'args'                => $token,
				),
			)
		);
		register_rest_route(
			self::REST_NAMESPACE,
			self::OPEN . '/(?P<issue_id>[0-9]{1,18})/(?P<token>[0-9a-f]{20})',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => $this->count( ... ),
				'permission_callback' => '__return_true', // Public endpoint: the token belongs to one reader.
				'args'                => $token,
			)
		);
	}

	/**
	 * Address behind the button "Unsubscribe" of mail programs.
	 *
	 * @param string $token Of SubscriberLinks.
	 */
	public static function get_leave_url( string $token ): string {
		return rest_url( self::REST_NAMESPACE . self::LEAVE . "/{$token}" );
	}

	/**
	 * Address of the invisible picture that counts openings.
	 *
	 * @param int $issue_id The issue.
	 */
	public static function get_open_url( int $issue_id ): string {
		return rest_url( self::REST_NAMESPACE . self::OPEN . "/{$issue_id}/" . self::sign( $issue_id ) );
	}

	/**
	 * Signature of an issue.
	 *
	 * @param int $issue_id The issue.
	 */
	private static function sign( int $issue_id ): string {
		return substr( hash_hmac( 'sha256', "pressylo_newsletter_open|{$issue_id}", wp_salt( 'nonce' ) ), 0, 20 );
	}

	/**
	 * One press, and it is done. No page and no question, as RFC 8058 wants it.
	 *
	 * @param WP_REST_Request $request From the mail program.
	 * @phpstan-param WP_REST_Request<array{token: string}> $request
	 */
	private function leave( WP_REST_Request $request ): WP_REST_Response {
		return new WP_REST_Response( null, $this->subscribers->leave( (string) $request->get_url_params()['token'], false ) ? 200 : 404 );
	}

	/**
	 * Older programs open the address in a browser. Only looking changes nothing.
	 *
	 * @param WP_REST_Request $request From the browser.
	 * @phpstan-param WP_REST_Request<array{token: string}> $request
	 */
	private function show_page( WP_REST_Request $request ): WP_REST_Response {
		return new WP_REST_Response( null, 302, array( 'Location' => $this->links->get_leave_url( (string) $request->get_url_params()['token'] ) ) );
	}

	/**
	 * Counts one opening. Nobody learns who it was.
	 *
	 * @param WP_REST_Request $request From the mail program.
	 * @phpstan-param WP_REST_Request<array{issue_id: string, token: string}> $request
	 */
	private function count( WP_REST_Request $request ): WP_REST_Response {
		$params = $request->get_url_params();
		$id     = (int) $params['issue_id'];
		if ( ! hash_equals( self::sign( $id ), (string) $params['token'] ) ) {
			return new WP_REST_Response( null, 404 );
		}
		$this->issues->add( $id, 'open_count', 1 );
		return new WP_REST_Response( null, 204, array( 'Cache-Control' => 'no-store' ) );
	}
}
