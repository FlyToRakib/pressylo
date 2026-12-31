<?php
/**
 * New entries for browsers, when no file can be written.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\LiveBlogs;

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

	/**
	 * What is needed.
	 *
	 * @param LiveBlogRepository $live_blogs Live blogs.
	 * @param LiveBlogs          $service    Makes the answer.
	 */
	public function __construct(
		private readonly LiveBlogRepository $live_blogs,
		private readonly LiveBlogs $service,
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
		return new WP_REST_Response( $answer ?? array(), $answer ? 200 : 404, array( 'Cache-Control' => 'public, max-age=10, s-maxage=10' ) );
	}
}
