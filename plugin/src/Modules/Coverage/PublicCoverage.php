<?php
/**
 * Special coverage as readers see it.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Coverage;

use Pressylo\Modules\Articles\PublicArticles;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Cache\PreparedLists;
use Pressylo\Platform\Data\Moment;
use Pressylo\Theme\PublicPages;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only published articles are named, in the order of the editors.
 */
final class PublicCoverage {

	/**
	 * A page with fewer articles helps nobody who searches.
	 */
	private const LEAST_ARTICLES = 3;
	private const MOST_ADDRESSES = 2000;

	/**
	 * What is needed.
	 *
	 * @param CoveragePackageRepository $packages        The packages.
	 * @param CoverageArticleRepository $articles        Their articles.
	 * @param PublicArticles            $public_articles What readers may see.
	 * @param PublicPages               $pages           Addresses.
	 * @param PreparedLists             $lists           Keeps finished lists.
	 */
	public function __construct(
		private readonly CoveragePackageRepository $packages,
		private readonly CoverageArticleRepository $articles,
		private readonly PublicArticles $public_articles,
		private readonly PublicPages $pages,
		private readonly PreparedLists $lists,
	) {
	}

	/**
	 * A package for readers.
	 *
	 * @param string $slug Last part of its address.
	 * @return array<string, mixed>|null
	 */
	public function find( string $slug ): ?array {
		$row = $this->packages->find_by_slug( $slug );
		return $row && CoverageStatus::Draft->value !== $row['status'] ? $this->describe( $row ) : null;
	}

	/**
	 * Packages for a list.
	 *
	 * @param int $limit  Most of them.
	 * @param int $offset How many are left out.
	 * @return list<array<string, mixed>>
	 */
	public function find_all( int $limit, int $offset = 0 ): array {
		return array_map( fn( array $row ): array => array_diff_key( $this->describe( $row ), array( 'articles' => true ) ), $this->packages->find_public( $limit, $offset ) );
	}

	/**
	 * Addresses for search engines.
	 *
	 * @return list<string>
	 */
	public function list_addresses(): array {
		$rows   = $this->packages->find_public( self::MOST_ADDRESSES );
		$counts = $this->articles->count_in( array_column( $rows, 'id' ) );
		$full   = array_filter( $rows, static fn( array $row ): bool => ( $counts[ $row['id'] ] ?? 0 ) >= self::LEAST_ARTICLES );
		return array_values( array_map( fn( array $row ): string => $this->pages->get_url( 'coverage', $row['slug'] ), $full ) );
	}

	/**
	 * Fills the zone of the front page.
	 *
	 * @param array<string, array<string, mixed>> $zones Zones of the page.
	 * @return array<string, array<string, mixed>>
	 */
	public function fill_zones( array $zones ): array {
		foreach ( $zones as $key => $zone ) {
			if ( 'special_coverage' !== $key ) {
				continue;
			}
			$row     = $zone['coverage_id'] ? $this->packages->find( $zone['coverage_id'], AccessScope::everything() ) : $this->packages->find_current();
			$package = $row && CoverageStatus::Published->value === $row['status'] ? $this->describe( $row ) : null;
			if ( ! $package ) {
				unset( $zones[ $key ] );
				continue;
			}
			$zones[ $key ] = array(
				'label'        => $package['title'],
				'url'          => $package['url'],
				'introduction' => $package['introduction'],
				'cover_id'     => $package['cover_id'],
				'articles'     => array_slice( $package['articles'], 0, max( 1, $zone['count'] ) ),
			) + $zone;
		}
		return $zones;
	}

	/**
	 * Where an article stands in its coverage.
	 *
	 * @param int $article_id The article.
	 * @return array<string, mixed>|null "title", "url", "number", "previous", "next" and "articles".
	 */
	public function find_series( int $article_id ): ?array {
		$found = $this->lists->get( "series:{$article_id}", 10 * MINUTE_IN_SECONDS, fn(): array => array( 'package_ids' => $this->articles->find_packages( $article_id ) ) );
		foreach ( $found['package_ids'] as $id ) {
			$row     = $this->packages->find( (int) $id, AccessScope::everything() );
			$package = $row && CoverageStatus::Draft->value !== $row['status'] ? $this->describe( $row ) : null;
			$place   = $package ? array_search( $article_id, $package['articles'], true ) : false;
			if ( $package && is_int( $place ) && count( $package['articles'] ) > 1 ) {
				return array(
					'title'    => $package['title'],
					'url'      => $package['url'],
					'number'   => $place + 1,
					'previous' => $package['articles'][ $place - 1 ] ?? 0,
					'next'     => $package['articles'][ $place + 1 ] ?? 0,
					'articles' => $package['articles'],
				);
			}
		}
		return null;
	}

	/**
	 * What readers may know.
	 *
	 * @param array<string, mixed> $row The package.
	 * @return array<string, mixed>
	 */
	private function describe( array $row ): array {
		return array(
			'id'              => $row['id'],
			'title'           => $row['title'],
			'url'             => $this->pages->get_url( 'coverage', $row['slug'] ),
			'introduction'    => $row['introduction'],
			'cover_id'        => $row['cover_id'],
			'is_running'      => CoverageStatus::Published->value === $row['status'],
			'published_at'    => Moment::format( $row['published_at'] ),
			'timeline'        => $row['timeline'] ?? array(),
			'live_article_id' => $row['live_article_id'] && $this->public_articles->keep_listed( array( $row['live_article_id'] ) ) ? $row['live_article_id'] : 0,
			'articles'        => $this->public_articles->keep_listed( $this->articles->find_articles( $row['id'] ) ),
		);
	}
}
