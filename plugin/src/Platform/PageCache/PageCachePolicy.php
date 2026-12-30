<?php
/**
 * How long a page may be kept outside of WordPress.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\PageCache;

use Pressylo\Platform\Newsroom\NewsroomPage;
use WP_Post;
use WP_Term;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One place decides for every public page. When it is not sure, a page is
 * private.
 */
final class PageCachePolicy {

	public const FRONT = 'pressylo-front';
	public const LISTS = 'pressylo-lists';

	private const ARTICLE_SECONDS   = DAY_IN_SECONDS;
	private const LIST_SECONDS      = 5 * MINUTE_IN_SECONDS;
	private const NOT_FOUND_SECONDS = 30;

	/**
	 * When pages cannot be cleared, nobody waits longer than this for a change.
	 */
	private const SHORT_SECONDS = 60;

	/**
	 * Cookies of people who see something that others do not see.
	 */
	private const PRIVATE_COOKIES = '/^(?:wordpress_logged_in|wordpress_sec|wp-postpass|comment_author)_/';

	/**
	 * What is needed.
	 *
	 * @param PageCaches $caches The caches in use.
	 */
	public function __construct( private readonly PageCaches $caches ) {
	}

	/**
	 * Sends the headers of the page that WordPress is about to make.
	 */
	public function send(): void {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || headers_sent() ) {
			return;
		}
		if ( $this->is_private() ) {
			NewsroomPage::forbid_caching();
			foreach ( $this->caches->get_active_plugins() as $plugin ) {
				$plugin->keep_private();
			}
			return;
		}
		$seconds  = self::get_lifetime();
		$marks    = self::get_marks();
		$networks = $this->caches->get_connected_networks();
		foreach ( $this->caches->get_active_plugins() as $plugin ) {
			$plugin->set_lifetime( $seconds );
			$plugin->mark_page( $marks );
		}
		if ( ! $networks ) {
			$seconds = min( $seconds, self::SHORT_SECONDS );
		} elseif ( $marks ) {
			header( 'Cache-Tag: ' . implode( ',', $marks ) );
		}
		header_remove( 'Expires' );
		header_remove( 'Pragma' );
		// The browser asks again on each visit, so readers see a change at once.
		header( "Cache-Control: public, max-age=0, s-maxage={$seconds}" . ( is_404() ? '' : ', stale-while-revalidate=60' ) );
	}

	/**
	 * Whether this page is only for the person who asks for it.
	 */
	private function is_private(): bool {
		$method = isset( $_SERVER['REQUEST_METHOD'] ) && is_string( $_SERVER['REQUEST_METHOD'] ) ? sanitize_key( $_SERVER['REQUEST_METHOD'] ) : 'get';
		if ( ! in_array( $method, array( 'get', 'head' ), true ) || is_user_logged_in() || is_preview() || is_search() || is_customize_preview() || ( defined( 'DONOTCACHEPAGE' ) && DONOTCACHEPAGE ) ) {
			return true;
		}
		if ( preg_grep( self::PRIVATE_COOKIES, array_map( strval( ... ), array_keys( $_COOKIE ) ) ) || preg_grep( '/^set-cookie:/i', headers_list() ) ) {
			return true;
		}
		$post = is_singular() ? get_queried_object() : null;
		return $post instanceof WP_Post && ( '' !== $post->post_password || ! in_array( $post->post_status, array( 'publish', 'inherit' ), true ) );
	}

	/**
	 * How long the page stays right by itself.
	 */
	private static function get_lifetime(): int {
		return match ( true ) {
			is_404()                           => self::NOT_FOUND_SECONDS,
			is_singular() && ! is_front_page() => self::ARTICLE_SECONDS,
			default                            => self::LIST_SECONDS,
		};
	}

	/**
	 * What the page is about.
	 *
	 * @return list<string>
	 */
	private static function get_marks(): array {
		$object = get_queried_object();
		return match ( true ) {
			is_404()                   => array(),
			is_front_page()            => array( self::FRONT ),
			$object instanceof WP_Post => array( self::mark_article( $object->ID ) ),
			$object instanceof WP_Term => array( self::mark_term( $object->term_id ) ),
			default                    => array( self::LISTS ),
		};
	}

	/**
	 * Mark of an article or page.
	 *
	 * @param int $id Post.
	 */
	public static function mark_article( int $id ): string {
		return "pressylo-article-{$id}";
	}

	/**
	 * Mark of a section or topic.
	 *
	 * @param int $id Term.
	 */
	public static function mark_term( int $id ): string {
		return "pressylo-section-{$id}";
	}
}
