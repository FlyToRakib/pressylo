<?php
/**
 * Finds out what a page is about.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Seo;

use Pressylo\Modules\Articles\ArticleRecords;
use Pressylo\Modules\Articles\ArticleVisibility;
use Pressylo\Modules\Articles\PublicArticles;
use Pressylo\Modules\Articles\ReaderLists;
use Pressylo\Modules\Taxonomy\Terms;
use Pressylo\Theme\Breadcrumbs;
use Pressylo\Theme\PublicPages;
use WP_Post;
use WP_Term;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Every value is worked out from the article. Nobody has to fill in a field for
 * search engines, and nothing is saved twice.
 */
final class PageDescriber {

	/**
	 * A list with fewer articles helps nobody who searches.
	 */
	public const LEAST_ARTICLES = 3;

	private const DESCRIPTION_LENGTH = 160;

	/**
	 * The page of this request.
	 *
	 * @var PageDescription|null
	 */
	private ?PageDescription $page = null;

	/**
	 * What is needed.
	 *
	 * @param SearchSettings $settings    What the owner decided.
	 * @param PublicArticles $articles    What readers know about articles.
	 * @param ArticleRecords $records     Their rows.
	 * @param ReaderLists    $lists       Tells the author of a page.
	 * @param PublicPages    $pages       Our own pages.
	 * @param Breadcrumbs    $breadcrumbs Way to this page.
	 */
	public function __construct(
		private readonly SearchSettings $settings,
		private readonly PublicArticles $articles,
		private readonly ArticleRecords $records,
		private readonly ReaderLists $lists,
		private readonly PublicPages $pages,
		private readonly Breadcrumbs $breadcrumbs,
	) {
	}

	/**
	 * The page of this request.
	 */
	public function get(): PageDescription {
		return $this->page ??= $this->describe();
	}

	/**
	 * An article, also outside of its page.
	 *
	 * @param WP_Post $post The article.
	 */
	public function describe_article( WP_Post $post ): PageDescription {
		$article = $this->articles->describe( $post->ID );
		if ( ! $article ) {
			return new PageDescription( 'other' );
		}
		$row      = $this->records->get( $post );
		$search   = is_array( $row['search_settings'] ) ? $row['search_settings'] : array();
		$settings = $this->settings->read();
		$sections = wp_get_post_categories( $post->ID );
		$sections = is_array( $sections ) ? array_map( intval( ... ), $sections ) : array();
		$own_rule = (string) ( $search['excerpt_rule'] ?? '' );
		$original = (string) ( $search['original_url'] ?? '' );
		$own      = (string) ( $search['title'] ?? '' );
		$is_open  = ArticleVisibility::is_public( $post, $row ) && '' === $post->post_password;
		return new PageDescription(
			'article',
			'' === $own ? self::read_text( $article['headline'] ) : $own,
			'' === $original ? $article['url'] : $original,
			$this->write_description( $post, (string) ( $search['description'] ?? '' ), null !== $row['retracted_at'] ),
			$is_open
				&& empty( $search['is_hidden'] )
				&& 'all' !== $row['review_limits']
				&& ( ! $row['is_sponsored'] || $settings['is_sponsored_indexed'] )
				&& ! in_array( $row['main_section_id'], $settings['hidden_section_ids'], true ),
			match ( true ) {
				'' !== $own_rule => $own_rule,
				array() !== array_intersect( $sections, $settings['quiet_section_ids'] ) => 'none',
				array() !== array_intersect( $sections, $settings['short_section_ids'] ) => 'short',
				default => 'normal',
			},
			'' === $row['social_headline'] ? self::read_text( $article['headline'] ) : $row['social_headline'],
			$article['image_id'] ? $article['image_id'] : self::find_first_picture( $post ),
			$article
		);
	}

	/**
	 * How an article will look in a search result, also before it is public.
	 *
	 * @param WP_Post $post The article.
	 * @return array{title: string, description: string, url: string, image_id: int}
	 */
	public function preview( WP_Post $post ): array {
		$row    = $this->records->get( $post );
		$search = is_array( $row['search_settings'] ) ? $row['search_settings'] : array();
		$own    = (string) ( $search['title'] ?? '' );
		$image  = (int) get_post_thumbnail_id( $post );
		return array(
			'title'       => '' === $own ? self::read_text( $post->post_title ) : $own,
			'description' => $this->write_description( $post, (string) ( $search['description'] ?? '' ), null !== $row['retracted_at'] ),
			'url'         => Redirects::get_public_address( $post ),
			'image_id'    => $image ? $image : self::find_first_picture( $post ),
		);
	}

	/**
	 * Finds out which page it is.
	 */
	private function describe(): PageDescription {
		if ( is_404() || is_search() || is_preview() || is_customize_preview() ) {
			return new PageDescription( 'other' );
		}
		$object = get_queried_object();
		$view   = $this->pages->get_current_view();
		$key    = $this->pages->get_current_key();
		$steps  = $this->breadcrumbs->get();
		if ( $view ) {
			// The list of all special coverage has no package.
			$package     = 'coverage' === $key ? (array) ( $view->data['package'] ?? array() ) : array();
			$facts       = $package ? $package : $view->data;
			$is_coverage = array() !== $package;
			$is_indexed  = $view->is_indexed && ( ! $is_coverage || $view->article_count >= self::LEAST_ARTICLES );
			$text        = $facts['introduction'] ?? '';
			return new PageDescription( $is_coverage ? 'coverage' : 'list', $view->title, self::number_page( self::get_own_address() ), self::shorten( is_string( $text ) ? $text : '' ), $is_indexed, social_title: $view->title, image_id: (int) ( $facts['cover_id'] ?? 0 ), steps: $steps );
		}
		if ( is_front_page() || ( is_home() && 'page' !== get_option( 'show_on_front' ) ) ) {
			$name = wp_specialchars_decode( (string) get_option( 'blogname' ), ENT_QUOTES );
			return new PageDescription( 'front', $name, self::number_page( home_url( '/' ) ), wp_specialchars_decode( (string) get_option( 'blogdescription' ), ENT_QUOTES ), true, social_title: $name );
		}
		if ( $object instanceof WP_Post && is_singular() ) {
			return 'post' === $object->post_type ? $this->add_steps( $this->describe_article( $object ), $steps ) : $this->describe_static_page( $object, $steps );
		}
		$count = (int) ( $GLOBALS['wp_query']->found_posts ?? 0 );
		if ( $object instanceof WP_Term && is_string( get_term_link( $object ) ) ) {
			$is_section = Terms::SECTION === $object->taxonomy;
			$is_hidden  = $is_section && in_array( $object->term_id, $this->settings->read()['hidden_section_ids'], true );
			$name       = Terms::get_name( $object );
			$text       = self::shorten( $object->description );
			if ( '' === $text ) {
				/* translators: 1: name of a section or topic, 2: name of the newspaper. */
				$text = sprintf( __( '%1$s: the latest news, stories and pictures from %2$s.', 'pressylo' ), $name, wp_specialchars_decode( (string) get_option( 'blogname' ), ENT_QUOTES ) );
			}
			return new PageDescription( $is_section ? 'section' : 'topic', $name, self::number_page( get_term_link( $object ) ), $text, $count >= self::LEAST_ARTICLES && ! $is_hidden, social_title: $name, steps: $steps );
		}
		$author = is_author() ? $this->lists->get_author() : null;
		if ( $author ) {
			$text = self::read_text( $author['biography'] );
			return new PageDescription( 'author', $author['name'], self::number_page( $author['url'] ), self::shorten( '' === $text ? $author['job_title'] : $text ), '' !== $text || $count >= self::LEAST_ARTICLES, social_title: $author['name'], image_id: $author['photo_id'], steps: $steps, author: $author );
		}
		return new PageDescription( 'list', url: self::number_page( self::get_own_address() ) );
	}

	/**
	 * A page such as "About us".
	 *
	 * @param WP_Post                                 $page  The page.
	 * @param list<array{label: string, url: string}> $steps Way to it.
	 */
	private function describe_static_page( WP_Post $page, array $steps ): PageDescription {
		$title = self::read_text( get_the_title( $page ) );
		return new PageDescription( 'page', $title, (string) get_permalink( $page ), $this->write_description( $page, '', false ), 'publish' === $page->post_status && '' === $page->post_password, social_title: $title, image_id: (int) get_post_thumbnail_id( $page ), steps: $steps );
	}

	/**
	 * Adds the way to an article.
	 *
	 * @param PageDescription                         $page  The article.
	 * @param list<array{label: string, url: string}> $steps Way to it.
	 */
	private function add_steps( PageDescription $page, array $steps ): PageDescription {
		return new PageDescription( $page->kind, $page->title, $page->url, $page->description, $page->is_indexed, $page->excerpt_rule, $page->social_title, $page->image_id, $page->article, $steps );
	}

	/**
	 * Own words, or the introduction, or the first paragraph.
	 *
	 * @param WP_Post $post         An article or page.
	 * @param string  $own          Written by a person.
	 * @param bool    $is_retracted Then the old text says nothing.
	 */
	private function write_description( WP_Post $post, string $own, bool $is_retracted ): string {
		if ( '' !== $own || '' !== $post->post_password || $is_retracted ) {
			return $own;
		}
		$text = self::read_text( $post->post_excerpt );
		if ( '' === $text && 1 === preg_match( '~<p[^>]*>(.*?)</p>~is', $post->post_content, $found ) ) {
			$text = self::read_text( strip_shortcodes( $found[1] ) );
		}
		return self::shorten( $text );
	}

	/**
	 * Cuts a text after a sentence, or after a word.
	 *
	 * @param string $text Any text.
	 */
	public static function shorten( string $text ): string {
		$text = self::read_text( $text );
		if ( mb_strlen( $text ) <= self::DESCRIPTION_LENGTH ) {
			return $text;
		}
		$part = mb_substr( $text, 0, self::DESCRIPTION_LENGTH );
		if ( 1 === preg_match( '/^(.{60,}[.!?।])(?=\s)/su', $part, $found ) ) {
			return $found[1];
		}
		return rtrim( (string) preg_replace( '/\s+\S*$/u', '', $part ), ' ,;:-' ) . '…';
	}

	/**
	 * Words without tags.
	 *
	 * @param string $html Any text.
	 */
	public static function read_text( string $html ): string {
		return trim( (string) preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' ) ) );
	}

	/**
	 * First picture in the text.
	 *
	 * @param WP_Post $post The article.
	 */
	private static function find_first_picture( WP_Post $post ): int {
		return 1 === preg_match( '/wp-image-(\d+)/', $post->post_content, $found ) ? (int) $found[1] : 0;
	}

	/**
	 * Address of this request without anything behind the "?".
	 */
	private static function get_own_address(): string {
		global $wp;
		return home_url( user_trailingslashit( (string) preg_replace( '~/page/\d+/?$~', '', $wp->request ) ) );
	}

	/**
	 * Address of this page of a list.
	 *
	 * @param string $url Address of the first page.
	 */
	private static function number_page( string $url ): string {
		$page = max( (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );
		if ( $page < 2 ) {
			return $url;
		}
		return '' === (string) get_option( 'permalink_structure' ) || str_contains( $url, '?' ) ? add_query_arg( 'paged', $page, $url ) : user_trailingslashit( trailingslashit( $url ) . "page/{$page}", 'paged' );
	}
}
