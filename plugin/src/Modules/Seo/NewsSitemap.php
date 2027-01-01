<?php
/**
 * Sitemap for Google News.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Seo;

use Pressylo\Modules\Articles\Articles;
use Pressylo\Modules\Articles\PublicArticles;
use Pressylo\Modules\Articles\ReaderListRepository;
use Pressylo\Platform\Brand\Brand;
use Pressylo\Platform\Cache\PreparedLists;
use WP;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Articles that were first published in the last two days, at most 1,000 in
 * each file. The first file is /news-sitemap.xml, the next /news-sitemap-2.xml.
 */
final class NewsSitemap {

	public const FILE = 'news-sitemap.xml';

	private const ADDRESS    = '~^news-sitemap(?:-([1-9]\\d?))?\\.xml$~D';
	private const MOST       = 1000;
	private const MOST_FILES = 10;
	private const SECONDS    = 5 * MINUTE_IN_SECONDS;
	private const NAMESPACES = 'xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:news="http://www.google.com/schemas/sitemap-news/0.9"';

	/**
	 * What is needed.
	 *
	 * @param ReaderListRepository $lists    The newest articles.
	 * @param PublicArticles       $articles What readers may see.
	 * @param PageDescriber        $pages    What search engines may see.
	 * @param SearchSettings       $settings Name in Google News.
	 * @param Brand                $brand    Name of the newspaper.
	 * @param PreparedLists        $prepared Keeps finished lists.
	 */
	public function __construct(
		private readonly ReaderListRepository $lists,
		private readonly PublicArticles $articles,
		private readonly PageDescriber $pages,
		private readonly SearchSettings $settings,
		private readonly Brand $brand,
		private readonly PreparedLists $prepared,
	) {
	}

	/**
	 * Its address.
	 */
	public static function get_url(): string {
		return home_url( '/' . self::FILE );
	}

	/**
	 * Addresses of all files that have articles now, at least the first.
	 *
	 * @return non-empty-list<string>
	 */
	public function list_urls(): array {
		$count = $this->prepared->get( 'news_sitemap_count', self::SECONDS, fn(): array => array( $this->lists->count_all( ...self::get_period() ) ) )[0] ?? 0;
		$urls  = array( self::get_url() );
		$files = min( self::MOST_FILES, (int) ceil( $count / self::MOST ) );
		for ( $page = 2; $page <= $files; $page++ ) {
			$urls[] = home_url( "/news-sitemap-{$page}.xml" );
		}
		return $urls;
	}

	/**
	 * From when to when articles are news, in UTC.
	 *
	 * @return array{string, string}
	 */
	private static function get_period(): array {
		return array( gmdate( 'Y-m-d H:i:s', time() - 2 * DAY_IN_SECONDS ), gmdate( 'Y-m-d H:i:s', time() + MINUTE_IN_SECONDS ) );
	}

	/**
	 * Answers the request.
	 *
	 * @param WP $request The request.
	 */
	public function answer( WP $request ): void {
		if ( 1 === preg_match( self::ADDRESS, $request->request, $found ) ) {
			TextAnswer::send( 'application/xml', $this->write( (int) ( $found[1] ?? 1 ) ), self::SECONDS );
		}
	}

	/**
	 * One file.
	 *
	 * @param int $page Its number.
	 */
	public function write( int $page = 1 ): string {
		$name  = $this->settings->read()['news_name'];
		$name  = '' === $name ? $this->brand->get_name() : $name;
		$lines = array( '<?xml version="1.0" encoding="UTF-8"?>', '<urlset ' . self::NAMESPACES . '>' );
		foreach ( $this->list_articles( $page ) as $article ) {
			$lines[] = '<url><loc>' . esc_xml( $article['url'] ) . '</loc><news:news><news:publication><news:name>' . esc_xml( $name ) . '</news:name><news:language>' . esc_xml( self::get_language( $article['language'] ) ) . '</news:language></news:publication><news:publication_date>' . esc_xml( $article['date'] ) . '</news:publication_date><news:title>' . esc_xml( $article['title'] ) . '</news:title></news:news></url>';
		}
		$lines[] = '</urlset>';
		return implode( "\n", $lines ) . "\n";
	}

	/**
	 * Articles of one file.
	 *
	 * @param int $page Its number.
	 * @return array<array-key, array{url: string, date: string, title: string, language: string}>
	 */
	private function list_articles( int $page ): array {
		return $this->prepared->get(
			"news_sitemap:{$page}",
			self::SECONDS,
			function () use ( $page ): array {
				$ids = $this->articles->keep_listed( $this->lists->find_newest( self::MOST, ( max( 1, $page ) - 1 ) * self::MOST, ...self::get_period() ) );
				$this->articles->prime( $ids );
				$articles = array();
				foreach ( $ids as $id ) {
					$post = get_post( $id );
					$view = $post instanceof WP_Post ? $this->pages->describe_article( $post ) : null;
					if ( $view && $view->is_indexed && $view->url === $view->article['url'] && ! $view->article['is_sponsored'] && ! $view->article['is_retracted'] ) {
						$articles[] = array(
							'url'      => $view->url,
							'date'     => $view->article['published_at'],
							'title'    => PageDescriber::read_text( $view->article['headline'] ),
							'language' => $view->article['language'],
						);
					}
				}
				return $articles;
			}
		);
	}

	/**
	 * A language as Google News wants it.
	 *
	 * @param string $code Of the article. Empty for the website.
	 */
	private static function get_language( string $code ): string {
		$language = strtolower( '' === $code ? get_bloginfo( 'language' ) : $code );
		return in_array( $language, array( 'zh-cn', 'zh-tw' ), true ) ? $language : (string) strtok( $language, '-' );
	}
}
