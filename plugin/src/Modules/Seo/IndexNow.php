<?php
/**
 * Tells search engines about news.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Seo;

use Pressylo\Core\Container;
use Pressylo\Modules\Articles\ArticleRecords;
use Pressylo\Modules\Taxonomy\Terms;
use Pressylo\Platform\Http\HttpClient;
use Pressylo\Platform\Http\OutsideRequestException;
use WP;
use WP_Post;
use WP_Term;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Bing and others take part in IndexNow, Google does not. Off until the owner
 * switches it on.
 */
final class IndexNow {

	private const SERVICE = 'https://api.indexnow.org/indexnow';
	private const KEY     = 'pressylo_index_now_key';
	private const PAUSE   = 'pressylo_index_now_pause';
	private const PROBLEM = 'pressylo_index_now_problem';
	private const AT_ONCE = 10000;

	/**
	 * What is needed.
	 *
	 * @param IndexNowAddressRepository $addresses What waits.
	 * @param SearchSettings            $settings  Whether it is on.
	 * @param PageDescriber             $pages     What search engines may see.
	 * @param ArticleRecords            $records   When readers saw a change.
	 * @param HttpClient                $http      Sends it.
	 */
	public function __construct(
		private readonly IndexNowAddressRepository $addresses,
		private readonly SearchSettings $settings,
		private readonly PageDescriber $pages,
		private readonly ArticleRecords $records,
		private readonly HttpClient $http,
	) {
	}

	/**
	 * Connects it with WordPress.
	 *
	 * @param Container $container Services.
	 */
	public static function register( Container $container ): void {
		add_action( 'parse_request', static fn( WP $request ) => $container->get( self::class )->answer( $request ) );
		foreach ( array( 'article_published', 'article_updated', 'article_unpublished' ) as $event ) {
			add_action( "pressylo_{$event}", static fn( array $payload ) => $container->get( self::class )->note( (int) $payload['article_id'], $event ) );
		}
		foreach ( array( Terms::SECTION, Terms::TOPIC ) as $taxonomy ) {
			add_action( "edited_{$taxonomy}", static fn( int $id ) => $container->get( self::class )->note_list( $id ), 99 );
		}
		foreach ( array( 'coverage_published', 'coverage_archived', 'coverage_updated' ) as $event ) {
			add_action( "pressylo_{$event}", static fn( array $payload ) => $container->get( self::class )->note_address( (string) ( $payload['url'] ?? '' ) ) );
		}
		add_action( 'wp_after_insert_post', static fn( int $id, WP_Post $post, bool $is_update, ?WP_Post $before ) => $container->get( self::class )->note_page( $post, $before ), 10, 4 );
	}

	/**
	 * Shows the key, so the search engine knows that the website sent the message.
	 *
	 * @param WP $request The request.
	 */
	private function answer( WP $request ): void {
		if ( 1 === preg_match( '/^[a-f0-9]{32}\\.txt$/D', $request->request ) && $this->is_on() && self::get_key() . '.txt' === $request->request ) {
			TextAnswer::send( 'text/plain', self::get_key(), HOUR_IN_SECONDS );
		}
	}

	/**
	 * Remembers an article that readers see differently now.
	 *
	 * @param int    $id    The article.
	 * @param string $event What happened.
	 */
	private function note( int $id, string $event ): void {
		$post = $this->is_on() ? get_post( $id ) : null;
		if ( ! $post instanceof WP_Post ) {
			return;
		}
		if ( 'article_unpublished' === $event ) {
			$this->addresses->add( Redirects::get_public_address( $post ) );
			return;
		}
		$updated = $this->records->get( $post )['updated_public_at'];
		// A changed comma is no news.
		if ( 'article_updated' === $event && ( ! $updated || strtotime( "{$updated} UTC" ) < time() - MINUTE_IN_SECONDS ) ) {
			return;
		}
		$page = $this->pages->describe_article( $post );
		if ( $page->is_indexed && ( $page->article['url'] ?? '' ) === $page->url ) {
			$this->addresses->add( $page->url );
		}
	}

	/**
	 * Remembers a section or topic whose name or text has changed.
	 *
	 * @param int $id The section or topic.
	 */
	private function note_list( int $id ): void {
		$term = get_term( $id );
		$url  = $term instanceof WP_Term && $term->count >= PageDescriber::LEAST_ARTICLES && ! in_array( $id, $this->settings->read()['hidden_section_ids'], true ) ? get_term_link( $term ) : '';
		$this->note_address( is_string( $url ) ? $url : '' );
	}

	/**
	 * Remembers one address.
	 *
	 * @param string $url A public page. Empty when readers do not see it.
	 */
	private function note_address( string $url ): void {
		if ( '' !== $url && $this->is_on() ) {
			$this->addresses->add( $url );
		}
	}

	/**
	 * Remembers a page that readers see now, or no longer.
	 *
	 * @param WP_Post      $post   As it is.
	 * @param WP_Post|null $before As it was.
	 */
	private function note_page( WP_Post $post, ?WP_Post $before ): void {
		if ( 'page' !== $post->post_type || ! in_array( 'publish', array( $post->post_status, $before->post_status ?? '' ), true ) ) {
			return;
		}
		$this->note_address( (string) get_permalink( 'publish' === $post->post_status || ! $before ? $post : $before ) );
	}

	/**
	 * Sends what waits. Runs every minute.
	 */
	public function send(): void {
		if ( ! $this->is_on() || get_transient( self::PAUSE ) ) {
			return;
		}
		$rows = $this->addresses->find_next( self::AT_ONCE );
		if ( ! $rows ) {
			return;
		}
		$body = wp_json_encode(
			array(
				'host'        => (string) wp_parse_url( home_url(), PHP_URL_HOST ),
				'key'         => self::get_key(),
				'keyLocation' => home_url( '/' . self::get_key() . '.txt' ),
				'urlList'     => array_column( $rows, 'url' ),
			),
			JSON_UNESCAPED_SLASHES
		);
		try {
			$status = $this->http->request( 'index_now', 'POST', self::SERVICE, array( 'Content-Type' => 'application/json; charset=utf-8' ), (string) $body )['status'];
		} catch ( OutsideRequestException ) {
			$status = 0;
		}
		if ( in_array( $status, array( 200, 202 ), true ) ) {
			$this->addresses->forget_until( $rows[ count( $rows ) - 1 ]['id'] );
			delete_option( self::PROBLEM );
			return;
		}
		// Too many requests, or a wrong key: a pause helps in both cases.
		set_transient( self::PAUSE, 1, HOUR_IN_SECONDS );
		$this->addresses->forget_older( gmdate( 'Y-m-d H:i:s', time() - 2 * DAY_IN_SECONDS ) );
		if ( in_array( $status, array( 400, 403, 422 ), true ) ) {
			update_option( self::PROBLEM, $status, false );
		}
	}

	/**
	 * What the search engines did not accept.
	 *
	 * @return list<string>
	 */
	public function find_problems(): array {
		$status = $this->is_on() ? (int) get_option( self::PROBLEM ) : 0;
		/* translators: 1: number of an error, 2: an address. */
		return $status ? array( sprintf( __( 'IndexNow refuses our messages (error %1$d). Check that %2$s can be opened.', 'pressylo' ), $status, home_url( '/' . self::get_key() . '.txt' ) ) ) : array();
	}

	/**
	 * Whether messages are sent.
	 */
	private function is_on(): bool {
		return $this->settings->read()['has_index_now'] && get_option( 'blog_public' );
	}

	/**
	 * The key. Everybody may know it.
	 */
	private static function get_key(): string {
		$key = get_option( self::KEY );
		if ( ! is_string( $key ) || 32 !== strlen( $key ) ) {
			$key = bin2hex( random_bytes( 16 ) );
			update_option( self::KEY, $key, false );
		}
		return $key;
	}
}
