<?php
/**
 * New entries for browsers, when no file can be written.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\LiveBlogs;

use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Limits\RateLimiter;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only what readers see anyway.
 */
final class LiveBlogRoute {

	public const REST_NAMESPACE = 'pressylo/v1';

	private const WRONG_KEYS = 60;

	/**
	 * What is needed.
	 *
	 * @param LiveBlogRepository $live_blogs Live blogs.
	 * @param LiveBlogs          $service    Makes the answer.
	 * @param RateLimiter        $limiter    Stops whoever guesses keys.
	 */
	public function __construct(
		private readonly LiveBlogRepository $live_blogs,
		private readonly LiveBlogs $service,
		private readonly RateLimiter $limiter,
	) {
	}

	/**
	 * Adds the address.
	 */
	public function register(): void {
		register_rest_route(
			self::REST_NAMESPACE,
			'/live/(?P<key>[a-z0-9]{24})',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => $this->answer( ... ),
				'permission_callback' => '__return_true', // Public endpoint: only published live blogs.
				'args'                => array( 'key' => array( 'type' => 'string' ) ),
			)
		);
	}

	/**
	 * The newest entries.
	 *
	 * @param WP_REST_Request $request The question.
	 * @phpstan-param WP_REST_Request<array{key: string}> $request
	 */
	private function answer( WP_REST_Request $request ): WP_REST_Response {
		$row    = $this->live_blogs->find_by_key( (string) $request['key'] );
		$answer = $row ? $this->service->describe_for_readers( $row['article_id'] ) : null;
		if ( ! $answer ) {
			// Many readers can share one connection, so only wrong keys count.
			$wait = $this->limiter->count( 'live_key:' . RateLimiter::get_connection( Actor::for_visitor()->address ), self::WRONG_KEYS, 5 * MINUTE_IN_SECONDS );
			if ( $wait > 0 ) {
				return new WP_REST_Response( array(), 429, array( 'Retry-After' => (string) $wait ) );
			}
		}
		return new WP_REST_Response( $answer ?? array(), $answer ? 200 : 404, array( 'Cache-Control' => 'public, max-age=10, s-maxage=10' ) );
	}
}
