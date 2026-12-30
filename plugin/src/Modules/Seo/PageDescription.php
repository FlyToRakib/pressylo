<?php
/**
 * What machines may know about a page.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Seo;

use Pressylo\Modules\Articles\PublicArticles;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Made once for each page. Head tags, cards for social networks, article data
 * and sitemaps all read from here, so they never contradict each other.
 */
final readonly class PageDescription {

	/**
	 * A page.
	 *
	 * @param string                                   $kind         "front", "article", "page", "section", "topic", "author", "coverage", "list" or "other".
	 * @param string                                   $title        Without the name of the publication.
	 * @param string                                   $url          Its main address. Empty for none.
	 * @param string                                   $description  One or two sentences.
	 * @param bool                                     $is_indexed   Whether search engines may show it.
	 * @param string                                   $excerpt_rule "normal", "short" or "none".
	 * @param string                                   $social_title Title for social networks.
	 * @param int                                      $image_id     Main picture. 0 for none.
	 * @param array<string, mixed>                     $article      From PublicArticles, for an article.
	 * @param list<array{label: string, url: string}>  $steps        From the front page to this page.
	 * @param array<string, mixed>                     $author       For the page of an author.
	 */
	public function __construct(
		public string $kind,
		public string $title = '',
		public string $url = '',
		public string $description = '',
		public bool $is_indexed = false,
		public string $excerpt_rule = 'normal',
		public string $social_title = '',
		public int $image_id = 0,
		public array $article = array(),
		public array $steps = array(),
		public array $author = array(),
	) {
	}
}
