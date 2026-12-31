<?php
/**
 * Knows which pages show something old after a change.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\FrontPage;

use Pressylo\Core\Container;
use Pressylo\Modules\Articles\PublicArticles;
use Pressylo\Modules\Taxonomy\Terms;
use Pressylo\Platform\PageCache\ChangedPages;
use Pressylo\Platform\PageCache\PageCacheCleaner;
use Pressylo\Platform\PageCache\PageCachePolicy;
use Pressylo\Theme\PublicPages;
use WP_Post;
use WP_Term;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * An article stands on its own page, the front page, in its sections and topics,
 * at its authors, and in the lists. A menu or the breaking bar stands everywhere.
 */
final class PageChanges {

	/**
	 * After these every page has changed.
	 */
	private const EVERYWHERE = array( 'menu_updated', 'breaking_bar_updated', 'section_created', 'section_updated', 'section_deleted', 'topic_updated', 'topic_deleted', 'appearance_updated', 'author_profile_updated', 'author_profile_merged', 'authors_taken_over' );

	/**
	 * After these an article has changed.
	 */
	private const ARTICLES = array( 'article_published', 'article_updated', 'article_unpublished', 'article_retracted', 'live_blog_started', 'live_blog_ended', 'live_update_published', 'live_update_changed', 'live_update_removed' );

	/**
	 * After these lists and the front page have changed, and the page in "url".
	 */
	private const LISTS = array( 'front_page_published', 'coverage_published', 'coverage_updated', 'coverage_archived', 'epaper_published', 'epaper_updated', 'epaper_unpublished', 'classified_published', 'classified_ended', 'page_published', 'page_updated', 'page_unpublished' );

	/**
	 * What is needed.
	 *
	 * @param PageCacheCleaner $cleaner  Clears.
	 * @param PublicArticles   $articles Authors of an article.
	 * @param PublicPages      $pages    Our own pages.
	 */
	public function __construct(
		private readonly PageCacheCleaner $cleaner,
		private readonly PublicArticles $articles,
		private readonly PublicPages $pages,
	) {
	}

	/**
	 * Listens to events. The lists of this website are marked before.
	 *
	 * @param Container $container Services.
	 */
	public static function register( Container $container ): void {
		foreach ( self::EVERYWHERE as $event ) {
			add_action( "pressylo_{$event}", static fn() => $container->get( PageCacheCleaner::class )->clear( new ChangedPages( is_all: true ) ), 20, 0 );
		}
		add_action(
			'pressylo_media_updated',
			static function ( array $payload ) use ( $container ): void {
				if ( ! empty( $payload['is_replaced'] ) ) {
					// Pages would show a file that is gone.
					$container->get( PageCacheCleaner::class )->clear( new ChangedPages( is_all: true ) );
				}
			},
			20
		);
		foreach ( self::ARTICLES as $event ) {
			add_action( "pressylo_{$event}", static fn( array $payload ) => $container->get( self::class )->clear_article( $payload['article_id'] ), 20 );
		}
		foreach ( self::LISTS as $event ) {
			add_action( "pressylo_{$event}", static fn( array $payload ) => $container->get( self::class )->clear_lists( $payload ), 20 );
		}
	}

	/**
	 * An article has changed.
	 *
	 * @param int $id The article.
	 */
	private function clear_article( int $id ): void {
		$marks     = array( PageCachePolicy::mark_article( $id ), PageCachePolicy::FRONT, PageCachePolicy::LISTS );
		$addresses = array( self::get_address( $id ), home_url( '/' ), (string) get_feed_link(), $this->pages->get_url( 'latest' ) );
		$terms     = wp_get_object_terms( $id, array( Terms::SECTION, Terms::TOPIC ) );
		foreach ( is_array( $terms ) ? $terms : array() as $term ) {
			$parents = Terms::SECTION === $term->taxonomy ? array_map( get_term( ... ), get_ancestors( $term->term_id, Terms::SECTION, 'taxonomy' ) ) : array();
			foreach ( array( $term, ...$parents ) as $place ) {
				$address = $place instanceof WP_Term ? get_term_link( $place ) : '';
				if ( $place instanceof WP_Term && is_string( $address ) ) {
					$marks[]     = PageCachePolicy::mark_term( $place->term_id );
					$addresses[] = $address;
				}
			}
		}
		$addresses = array_merge( $addresses, array_column( $this->articles->get_byline( $id ), 'url' ) );
		/**
		 * Addresses that show an article, so caches forget them when it changes.
		 *
		 * @since 1.0.0
		 *
		 * @param list<string> $addresses Full addresses.
		 * @param int          $id        The article.
		 */
		$addresses = apply_filters( 'pressylo_article_addresses', $addresses, $id );
		$this->cleaner->clear( new ChangedPages( array_values( array_unique( $marks ) ), self::keep_addresses( $addresses ) ) );
	}

	/**
	 * The front page, a special coverage or a page has changed.
	 *
	 * @param array<string, mixed> $payload "page_id" and "url", if there are any.
	 */
	private function clear_lists( array $payload ): void {
		$marks = array( PageCachePolicy::FRONT, PageCachePolicy::LISTS );
		if ( isset( $payload['page_id'] ) ) {
			$marks[] = PageCachePolicy::mark_article( (int) $payload['page_id'] );
		}
		$page = isset( $payload['page_key'] ) ? PlannedPage::from_key( (string) $payload['page_key'] ) : null;
		if ( $page && $page->section_id ) {
			$marks[] = PageCachePolicy::mark_term( $page->section_id );
		}
		$this->cleaner->clear( new ChangedPages( $marks, self::keep_addresses( array( home_url( '/' ), $page?->get_url(), $payload['url'] ?? '', $this->pages->get_url( 'coverage' ), $this->pages->get_url( 'epaper' ), $this->pages->get_url( 'classifieds' ) ) ) ) );
	}

	/**
	 * Address of an article, also when it was just taken away.
	 *
	 * @param int $id The article.
	 */
	private static function get_address( int $id ): string {
		$post = get_post( $id );
		if ( ! $post instanceof WP_Post ) {
			return '';
		}
		$public              = clone $post;
		$public->post_status = 'publish';
		$public->post_name   = str_replace( '__trashed', '', $post->post_name );
		$public->filter      = 'sample';
		return (string) get_permalink( $public );
	}

	/**
	 * Only real addresses, each one once.
	 *
	 * @param mixed $addresses What was found.
	 * @return list<string>
	 */
	private static function keep_addresses( mixed $addresses ): array {
		return array_values( array_unique( array_filter( is_array( $addresses ) ? $addresses : array(), static fn( mixed $address ): bool => is_string( $address ) && '' !== $address ) ) );
	}
}
