<?php
/**
 * What one of our pages shows.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Theme;

use Pressylo\Modules\Articles\Articles;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The articles become the list of the page, so themes read them as always.
 */
final readonly class PublicPageView {

	/**
	 * What is on it.
	 *
	 * @param string               $title         Its heading.
	 * @param array<string, mixed> $data          For the file of the theme.
	 * @param list<int>            $article_ids   Articles of this page of the list.
	 * @param int                  $article_count Articles on all pages.
	 * @param bool                 $is_indexed    Whether search engines may show it.
	 * @param bool                 $is_cacheable  Whether it is the same for everybody.
	 */
	public function __construct(
		public string $title,
		public array $data = array(),
		public array $article_ids = array(),
		public int $article_count = 0,
		public bool $is_indexed = false,
		public bool $is_cacheable = true,
	) {
	}
}
