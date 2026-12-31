<?php
/**
 * What ads need to know about a page.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Made once for each page.
 */
final readonly class AdPage {

	/**
	 * A page.
	 *
	 * @param string    $kind             One of Targeting::PAGES. Empty for a page without ads.
	 * @param int       $article_id       The article, 0 for none.
	 * @param list<int> $section_ids      Its sections and those above.
	 * @param list<int> $topic_ids        Its topics.
	 * @param string    $language         E.g. "bn".
	 * @param bool      $allows_networks  Whether an ad network may be used.
	 * @param int       $sponsor_id       Only ads of this advertiser. 0 for all.
	 * @param int       $coverage_id      The package of special coverage, 0 for none.
	 */
	public function __construct(
		public string $kind,
		public int $article_id = 0,
		public array $section_ids = array(),
		public array $topic_ids = array(),
		public string $language = '',
		public bool $allows_networks = false,
		public int $sponsor_id = 0,
		public int $coverage_id = 0,
	) {
	}
}
