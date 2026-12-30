<?php
/**
 * Improves the sitemaps of WordPress.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Seo;

use Closure;
use Pressylo\Core\Container;
use Pressylo\Modules\Articles\Articles;
use Pressylo\Modules\Authors\PublicAuthors;
use Pressylo\Modules\Taxonomy\Terms;
use Pressylo\Platform\Cache\PreparedLists;
use Pressylo\Platform\PageCache\PageCachePolicy;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WordPress makes them. We leave out what search engines may not show, add the
 * day of the last change, and answer from prepared lists.
 */
final class Sitemaps {

	private const SECONDS        = 15 * MINUTE_IN_SECONDS;
	private const MOST_AUTHORS   = 2000;
	private const LEAST_ARTICLES = 3;

	/**
	 * What is needed.
	 *
	 * @param SitemapRepository $articles Open articles and full lists.
	 * @param PublicAuthors     $authors  Their pages.
	 * @param SearchSettings    $settings What the owner decided.
	 * @param PreparedLists     $prepared Keeps finished lists.
	 */
	public function __construct(
		private readonly SitemapRepository $articles,
		private readonly PublicAuthors $authors,
		private readonly SearchSettings $settings,
		private readonly PreparedLists $prepared,
	) {
	}

	/**
	 * Connects it with WordPress.
	 *
	 * @param Container $container Services.
	 */
	public static function register( Container $container ): void {
		$sitemaps = static fn(): self => $container->get( self::class );
		add_filter( 'wp_sitemaps_posts_pre_url_list', static fn( mixed $entries, string $type, int $page ): mixed => 'post' === $type ? $sitemaps()->list_articles( $page ) : $entries, 10, 3 );
		add_filter( 'wp_sitemaps_posts_pre_max_num_pages', static fn( mixed $count, string $type ): mixed => 'post' === $type ? $sitemaps()->count_pages() : $count, 10, 2 );
		add_filter( 'wp_sitemaps_posts_query_args', static fn( array $query ): array => array( 'has_password' => false ) + $query );
		add_filter(
			'wp_sitemaps_posts_entry',
			static fn( array $entry, WP_Post $post ): array => $entry + array( 'lastmod' => (string) get_post_modified_time( DATE_ATOM, true, $post ) ),
			10,
			2
		);
		add_filter( 'wp_sitemaps_taxonomies_pre_url_list', static fn( mixed $entries, string $taxonomy, int $page ): mixed => $sitemaps()->list_terms( $taxonomy, $page ) ?? $entries, 10, 3 );
		add_filter( 'wp_sitemaps_taxonomies_pre_max_num_pages', static fn( mixed $count, string $taxonomy ): mixed => $sitemaps()->count_term_pages( $taxonomy ) ?? $count, 10, 2 );
		// Authors have their own pages, also those without an account.
		add_filter( 'wp_sitemaps_add_provider', static fn( mixed $provider, string $name ): mixed => 'users' === $name ? false : $provider, 10, 2 );
		add_action(
			'init',
			static function () use ( $sitemaps ): void {
				/**
				 * Adds a sitemap of pages that are no posts.
				 *
				 * @param array<string, Closure(): list<string>> $lists All addresses by the name of the sitemap. Only small letters.
				 */
				$lists = apply_filters( 'pressylo_sitemaps', array( 'authors' => static fn(): array => $sitemaps()->list_authors() ) );
				foreach ( $lists as $name => $list_addresses ) {
					wp_register_sitemap_provider( $name, new ListSitemap( $name, $list_addresses ) );
				}
			},
			20
		);
		// WordPress ends the request itself at 10.
		add_action(
			'template_redirect',
			static function () use ( $container ): void {
				if ( '' !== (string) get_query_var( 'sitemap' ) ) {
					$container->get( PageCachePolicy::class )->send();
				}
			},
			5
		);
	}

	/**
	 * Articles of one page of the sitemap.
	 *
	 * @param int $page Its number.
	 * @return list<array{loc: string, lastmod: string}>
	 */
	private function list_articles( int $page ): array {
		$most     = wp_sitemaps_get_max_urls( 'post' );
		$settings = $this->settings->read();
		$rows     = $this->articles->find_open( $most, ( max( 1, $page ) - 1 ) * $most, $settings['hidden_section_ids'], $settings['is_sponsored_indexed'] );
		_prime_post_caches( array_column( $rows, 'id' ), true, false );
		$entries = array();
		foreach ( $rows as $row ) {
			$post = get_post( $row['id'] );
			if ( $post instanceof WP_Post && '' === $post->post_password ) {
				$entries[] = array(
					'loc'     => (string) get_permalink( $post ),
					'lastmod' => (string) mysql2date( DATE_ATOM, max( (string) $row['updated_public_at'], (string) $row['published_at'] ), false ),
				);
			}
		}
		return $entries;
	}

	/**
	 * Pages of the sitemap of the articles.
	 */
	private function count_pages(): int {
		$settings = $this->settings->read();
		$count    = $this->prepared->get( 'sitemap_count', self::SECONDS, fn(): array => array( $this->articles->count_open( $settings['hidden_section_ids'], $settings['is_sponsored_indexed'] ) ) )[0] ?? 0;
		return (int) ceil( $count / wp_sitemaps_get_max_urls( 'post' ) );
	}

	/**
	 * Sections or topics of one page of the sitemap.
	 *
	 * @param string $taxonomy Sections or topics.
	 * @param int    $page     Its number.
	 * @return list<array{loc: string, lastmod: string}>|null Null for lists that are not ours.
	 */
	private function list_terms( string $taxonomy, int $page ): ?array {
		if ( ! in_array( $taxonomy, array( Terms::SECTION, Terms::TOPIC ), true ) ) {
			return null;
		}
		$most = wp_sitemaps_get_max_urls( 'term' );
		$rows = $this->prepared->get( "sitemap_terms:{$taxonomy}:{$page}", self::SECONDS, fn(): array => $this->articles->find_full_terms( $taxonomy, self::LEAST_ARTICLES, $most, ( max( 1, $page ) - 1 ) * $most ) );
		_prime_term_caches( array_column( $rows, 'id' ), false );
		$hidden  = $this->settings->read()['hidden_section_ids'];
		$entries = array();
		foreach ( $rows as $row ) {
			$url = in_array( $row['id'], $hidden, true ) ? '' : get_term_link( $row['id'], $taxonomy );
			if ( is_string( $url ) && '' !== $url ) {
				$entries[] = array(
					'loc'     => $url,
					'lastmod' => (string) mysql2date( DATE_ATOM, $row['published_at'], false ),
				);
			}
		}
		return $entries;
	}

	/**
	 * Pages of the sitemap of sections or topics.
	 *
	 * @param string $taxonomy Sections or topics.
	 * @return int|null Null for lists that are not ours.
	 */
	private function count_term_pages( string $taxonomy ): ?int {
		if ( ! in_array( $taxonomy, array( Terms::SECTION, Terms::TOPIC ), true ) ) {
			return null;
		}
		$count = $this->prepared->get( "sitemap_term_count:{$taxonomy}", self::SECONDS, fn(): array => array( $this->articles->count_full_terms( $taxonomy, self::LEAST_ARTICLES ) ) )[0] ?? 0;
		return (int) ceil( $count / wp_sitemaps_get_max_urls( 'term' ) );
	}

	/**
	 * Pages of authors who tell something about themselves.
	 *
	 * @return list<string>
	 */
	private function list_authors(): array {
		$authors = array_filter( $this->authors->find_all( self::MOST_AUTHORS ), static fn( array $author ): bool => '' !== trim( $author['biography'] ) );
		return array_values( array_column( $authors, 'url' ) );
	}
}
