<?php
/**
 * A sitemap of pages that are no posts.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Seo;

use Closure;
use WP_Sitemaps_Provider;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * For authors and special coverage. It stands beside those of WordPress.
 */
final class ListSitemap extends WP_Sitemaps_Provider {

	/**
	 * A sitemap.
	 *
	 * @param string                  $name           Its name. Only small letters.
	 * @param Closure(): list<string> $list_addresses All addresses.
	 */
	public function __construct( string $name, private readonly Closure $list_addresses ) {
		$this->name        = $name;
		$this->object_type = $name;
	}

	/**
	 * Addresses of one page of it.
	 *
	 * @param int    $page_num       Number of the page.
	 * @param string $object_subtype Not used.
	 * @return list<array{loc: string}>
	 */
	public function get_url_list( $page_num, $object_subtype = '' ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundInExtendedClassAfterLastUsed -- WordPress's class gives it.
		$most = wp_sitemaps_get_max_urls( $this->object_type );
		return array_map( static fn( string $url ): array => array( 'loc' => $url ), array_slice( ( $this->list_addresses )(), ( max( 1, (int) $page_num ) - 1 ) * $most, $most ) );
	}

	/**
	 * How many pages it has.
	 *
	 * @param string $object_subtype Not used.
	 */
	public function get_max_num_pages( $object_subtype = '' ): int { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- WordPress's class gives it.
		return (int) ceil( count( ( $this->list_addresses )() ) / wp_sitemaps_get_max_urls( $this->object_type ) );
	}
}
