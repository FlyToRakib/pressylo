<?php
/**
 * Opens our own pages once a day.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Seo;

use Pressylo\Modules\Taxonomy\Terms;
use Pressylo\Platform\Http\HttpClient;
use Pressylo\Platform\Http\OutsideRequestException;
use WP_Term;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Finds sitemaps that nobody can read, and kinds of pages that take long.
 */
final class PageProbe {

	private const RESULT = 'pressylo_page_probe';

	/**
	 * Without a cache, a page should be ready in this time.
	 */
	private const SLOW_SECONDS = 1.5;
	private const WAIT         = 15;

	/**
	 * What is needed.
	 *
	 * @param HttpClient $http Asks.
	 */
	public function __construct( private readonly HttpClient $http ) {
	}

	/**
	 * Opens them. Runs once a day.
	 */
	public function run(): void {
		$results = array();
		foreach ( self::find_pages() as $key => $url ) {
			$results[ $key ] = $this->open( $url, str_ends_with( $key, 'sitemap' ) );
		}
		update_option( self::RESULT, $results, false );
	}

	/**
	 * Sitemaps that search engines cannot read.
	 *
	 * @return list<string>
	 */
	public static function find_problems(): array {
		$problems = array();
		$results  = self::read();
		if ( ! get_option( 'blog_public' ) || empty( $results['front']['is_ok'] ) ) {
			// Nothing to find, or the server cannot open its own pages. Then we know nothing.
			return array();
		}
		if ( isset( $results['sitemap'] ) && ! $results['sitemap']['is_ok'] ) {
			$problems[] = __( 'Search engines cannot read the sitemap. A file on the server or another plugin may stand in its place.', 'pressylo' );
		}
		if ( isset( $results['news_sitemap'] ) && ! $results['news_sitemap']['is_ok'] ) {
			$problems[] = __( 'Search engines cannot read the sitemap for news. A file on the server or another plugin may stand in its place.', 'pressylo' );
		}
		return $problems;
	}

	/**
	 * Kinds of pages that take long.
	 *
	 * @return list<string>
	 */
	public static function find_slow_pages(): array {
		$labels = array(
			'front'   => __( 'Front page', 'pressylo' ),
			'article' => __( 'Article', 'pressylo' ),
			'section' => __( 'Section', 'pressylo' ),
		);
		$slow   = array();
		foreach ( array_intersect_key( self::read(), $labels ) as $key => $result ) {
			if ( $result['is_ok'] && $result['seconds'] > self::SLOW_SECONDS ) {
				/* translators: 1: kind of a page, 2: number of seconds. */
				$slow[] = sprintf( __( '%1$s: the server needs %2$s seconds. A cache for pages helps most. Else look for a slow plugin.', 'pressylo' ), $labels[ $key ], number_format_i18n( $result['seconds'], 1 ) );
			}
		}
		return $slow;
	}

	/**
	 * What was found last time.
	 *
	 * @return array<string, array{is_ok: bool, seconds: float}>
	 */
	private static function read(): array {
		$results = get_option( self::RESULT );
		return is_array( $results ) ? $results : array();
	}

	/**
	 * One page of each kind.
	 *
	 * @return array<string, string>
	 */
	private static function find_pages(): array {
		$pages    = array(
			'front'        => home_url( '/' ),
			'sitemap'      => (string) get_sitemap_url( 'index' ),
			'news_sitemap' => NewsSitemap::get_url(),
		);
		$articles = get_posts(
			array(
				'numberposts'  => 1,
				'has_password' => false,
			)
		);
		$sections = get_terms(
			array(
				'taxonomy' => Terms::SECTION,
				'orderby'  => 'count',
				'order'    => 'DESC',
				'number'   => 1,
			)
		);
		if ( $articles ) {
			$pages['article'] = (string) get_permalink( $articles[0] );
		}
		$url = is_array( $sections ) && ( $sections[0] ?? null ) instanceof WP_Term ? get_term_link( $sections[0] ) : '';
		if ( is_string( $url ) && '' !== $url ) {
			$pages['section'] = $url;
		}
		return $pages;
	}

	/**
	 * Opens a page two times. The faster one counts, because a server can be busy for a moment.
	 *
	 * @param string $url        Its address.
	 * @param bool   $is_sitemap Whether it must be a sitemap.
	 * @return array{is_ok: bool, seconds: float}
	 */
	private function open( string $url, bool $is_sitemap ): array {
		$seconds = (float) self::WAIT;
		$is_ok   = false;
		foreach ( $is_sitemap ? array( 1 ) : array( 1, 2 ) as $try ) {
			$begin = microtime( true );
			try {
				// The number leads past a cache of pages.
				$answer = $this->http->request( 'own_website', 'GET', $is_sitemap ? $url : add_query_arg( 'pressylo-probe', time() . $try, $url ), array(), '', self::WAIT, true );
			} catch ( OutsideRequestException ) {
				break;
			}
			$is_ok   = 200 === $answer['status'] && ( ! $is_sitemap || 1 === preg_match( '/<(?:sitemapindex|urlset)[\s>]/', $answer['body'] ) );
			$seconds = min( $seconds, microtime( true ) - $begin );
		}
		return array(
			'is_ok'   => $is_ok,
			'seconds' => round( $seconds, 2 ),
		);
	}
}
