<?php
/**
 * Shows a draft to somebody with a link.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

use Pressylo\Core\Container;
use WP_Post;
use WP_Query;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * With the theme of the newspaper, exactly as readers will see it. Only this
 * one article, never for search engines and never kept in a cache.
 */
final class PreviewPage {

	public const PARAMETER = 'pressylo_preview';

	/**
	 * Connects it. Without the parameter nothing at all happens.
	 *
	 * @param Container $container Services.
	 */
	public static function register( Container $container ): void {
		$token = isset( $_GET[ self::PARAMETER ] ) && is_string( $_GET[ self::PARAMETER ] ) ? sanitize_key( wp_unslash( $_GET[ self::PARAMETER ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- The secret of the link is the proof.
		if ( 64 !== strlen( $token ) ) {
			return;
		}
		add_filter(
			'posts_results',
			static function ( mixed $posts, WP_Query $query ) use ( $container, $token ): mixed {
				$post = is_array( $posts ) ? reset( $posts ) : null;
				if ( ! $query->is_main_query() || ! $query->is_singular() || ! $post instanceof WP_Post || 'publish' === $post->post_status || 'trash' === $post->post_status || $container->get( PreviewLinkRepository::class )->find_article( $token ) !== $post->ID ) {
					return $posts;
				}
				// Also when the embargo came after the link.
				if ( ArticleVisibility::is_under_embargo( $container->get( ArticleRecords::class )->get( $post ) ) ) {
					return $posts;
				}
				self::protect();
				// Only for this page. Nothing is saved.
				$copy                 = clone $post;
				$copy->post_status    = 'publish';
				$copy->comment_status = 'closed';
				$copy->ping_status    = 'closed';
				return array( $copy );
			},
			10,
			2
		);
	}

	/**
	 * Keeps the page out of caches and search engines.
	 */
	private static function protect(): void {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- All cache plugins know this name.
		}
		remove_action( 'template_redirect', 'redirect_canonical' );
		add_filter( 'wp_robots', 'wp_robots_no_robots' );
		if ( ! headers_sent() ) {
			nocache_headers();
			header( 'X-Robots-Tag: noindex, nofollow' );
			header( 'Referrer-Policy: no-referrer' );
		}
	}

	/**
	 * Address of a link.
	 *
	 * @param int    $article_id The article.
	 * @param string $token      Its secret.
	 */
	public static function get_url( int $article_id, string $token ): string {
		return add_query_arg(
			array(
				'p'             => $article_id,
				self::PARAMETER => $token,
			),
			home_url( '/' )
		);
	}
}
