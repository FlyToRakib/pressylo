<?php
/**
 * Functions for themes.
 *
 * Values are plain and not escaped. The theme escapes them when it prints them.
 * Only fields whose name ends in "_html" are finished HTML. Nothing here tells
 * what the public may not see. New functions may come, old ones stay.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

use Pressylo\Core\Plugin;
use Pressylo\Modules\Articles\ArticleDisplay;
use Pressylo\Modules\Articles\ArticleRecords;
use Pressylo\Modules\Articles\Corrections;
use Pressylo\Modules\Articles\PublicArticles;
use Pressylo\Modules\Articles\ReaderLists;
use Pressylo\Modules\Authors\PublicAuthors;
use Pressylo\Modules\Coverage\PublicCoverage;
use Pressylo\Modules\EPaper\PublicEpaper;
use Pressylo\Modules\FrontPage\Appearance;
use Pressylo\Modules\FrontPage\BreakingBar;
use Pressylo\Modules\FrontPage\FrontPage;
use Pressylo\Modules\FrontPage\PlannedPage;
use Pressylo\Modules\LiveBlogs\LiveBlogView;
use Pressylo\Platform\Brand\Brand;
use Pressylo\Platform\Brand\DateLine;
use Pressylo\Platform\Brand\Publication;
use Pressylo\Theme\Breadcrumbs;
use Pressylo\Theme\PublicPages;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Version of these functions.
 */
const PRESSYLO_THEME_API = 1;

/**
 * One article, as readers may see it.
 *
 * Empty when it is not public.
 *
 * @param WP_Post|int $post The article. 0 for the present one.
 * @return array<string, mixed>
 */
function pressylo_get_article( WP_Post|int $post = 0 ): array {
	return Plugin::get_container()->get( PublicArticles::class )->describe( pressylo_get_article_id( $post ) ) ?? array();
}

/**
 * Id of an article.
 *
 * @param WP_Post|int $post The article. 0 for the present one.
 * @return int
 */
function pressylo_get_article_id( WP_Post|int $post = 0 ): int {
	return $post instanceof WP_Post ? $post->ID : ( $post > 0 ? $post : (int) get_the_ID() );
}

/**
 * Loads everything for a list together, so no card needs a query.
 *
 * @param list<int> $ids Articles.
 * @return void
 */
function pressylo_prime_articles( array $ids ): void {
	Plugin::get_container()->get( PublicArticles::class )->prime( $ids );
}

/**
 * Who wrote it.
 *
 * @param WP_Post|int $post The article. 0 for the present one.
 * @return list<array<string, mixed>>
 */
function pressylo_get_byline( WP_Post|int $post = 0 ): array {
	return Plugin::get_container()->get( PublicArticles::class )->get_byline( pressylo_get_article_id( $post ) );
}

/**
 * Main headings of an article. Their ids are in the text.
 *
 * @param WP_Post|int $post The article. 0 for the present one.
 * @return list<array<string, mixed>>
 */
function pressylo_get_article_outline( WP_Post|int $post = 0 ): array {
	$article = get_post( pressylo_get_article_id( $post ) );
	return $article instanceof WP_Post ? ArticleDisplay::get_outline( $article ) : array();
}

/**
 * Main video, sound or gallery.
 *
 * "kind" is empty when there is none. "player_html" is finished HTML, "caption" and "credit" belong to it.
 *
 * @param WP_Post|int $post The article. 0 for the present one.
 * @return array<string, mixed>
 */
function pressylo_get_lead_media( WP_Post|int $post = 0 ): array {
	return Plugin::get_container()->get( ArticleDisplay::class )->get_lead_media( pressylo_get_article_id( $post ) );
}

/**
 * What was wrong in an article.
 *
 * @param WP_Post|int $post The article. 0 for the present one.
 * @return list<array<string, mixed>>
 */
function pressylo_get_corrections( WP_Post|int $post = 0 ): array {
	$id = pressylo_get_article_id( $post );
	return Plugin::get_container()->get( PublicArticles::class )->describe( $id ) ? Plugin::get_container()->get( Corrections::class )->get_public( $id ) : array();
}

/**
 * Addresses for sharing. Nothing is loaded from the services.
 *
 * @param WP_Post|int $post The article. 0 for the present one.
 * @return list<array<string, mixed>>
 */
function pressylo_get_share_links( WP_Post|int $post = 0 ): array {
	return Plugin::get_container()->get( ArticleDisplay::class )->get_share_links( pressylo_get_article_id( $post ) );
}

/**
 * More about the same: chosen by hand first, then topic and section.
 *
 * @param WP_Post|int $post The article. 0 for the present one.
 * @param int         $limit How many.
 * @return list<int>
 */
function pressylo_get_related_articles( WP_Post|int $post = 0, int $limit = 4 ): array {
	$article = get_post( pressylo_get_article_id( $post ) );
	if ( ! $article instanceof WP_Post || 'post' !== $article->post_type ) {
		return array();
	}
	$row = Plugin::get_container()->get( ArticleRecords::class )->get( $article );
	return Plugin::get_container()->get( ReaderLists::class )->get_related( $article, array_values( array_map( intval( ... ), $row['related_ids'] ?? array() ) ), $row['main_section_id'], $limit );
}

/**
 * Newest articles.
 *
 * @param array<string, mixed> $args "limit" (10), "format" (all) and "section_id" (all).
 * @return list<int>
 */
function pressylo_get_latest_articles( array $args = array() ): array {
	$limit      = min( 50, max( 1, (int) ( $args['limit'] ?? 10 ) ) );
	$section_id = (int) ( $args['section_id'] ?? 0 );
	$lists      = Plugin::get_container()->get( ReaderLists::class );
	return $section_id ? $lists->get_in_term( $section_id, $limit ) : $lists->get_latest( $limit, (string) ( $args['format'] ?? '' ) );
}

/**
 * Articles that most people read. Empty as long as nobody counts.
 *
 * @param array<string, mixed> $args "limit" (5).
 * @return list<int>
 */
function pressylo_get_most_read( array $args = array() ): array {
	$ids = array();
	/**
	 * The module that counts readers answers here.
	 *
	 * @since 1.0.0
	 *
	 * @param list<int>            $ids  Articles, the most read first.
	 * @param array<string, mixed> $args What the theme wants.
	 */
	$ids = apply_filters( 'pressylo_most_read', $ids, $args );
	return is_array( $ids ) ? Plugin::get_container()->get( PublicArticles::class )->keep_listed( array_values( array_map( intval( ... ), $ids ) ), min( 50, max( 1, (int) ( $args['limit'] ?? 5 ) ) ) ) : array();
}

/**
 * Zones of the front page with their articles.
 *
 * @return array{layout: string, is_arranged: bool, zones: array<string, array<string, mixed>>}
 */
function pressylo_get_front_page(): array {
	return Plugin::get_container()->get( FrontPage::class )->get( PlannedPage::front() );
}

/**
 * Zones at the top of a section page with their articles.
 *
 * @param int $section_id The section.
 * @return array{layout: string, is_arranged: bool, zones: array<string, array<string, mixed>>}
 */
function pressylo_get_section_page( int $section_id ): array {
	return Plugin::get_container()->get( FrontPage::class )->get( PlannedPage::section( $section_id ) );
}

/**
 * State and entries of a live blog. They are also printed after the text of
 * the article, so a theme needs this only for places of its own.
 *
 * @param int $article_id The article.
 * @param int $limit      Most entries.
 * @return array<string, mixed> "status", "label" and "updates".
 */
function pressylo_get_live_updates( int $article_id, int $limit = 50 ): array {
	return Plugin::get_container()->get( LiveBlogView::class )->get( $article_id, $limit );
}

/**
 * Special coverage, the newest first: "title", "url", "introduction",
 * "cover_id", "is_running" and "live_article_id".
 *
 * @param array<string, mixed> $args "limit" (4).
 * @return list<array<string, mixed>>
 */
function pressylo_get_coverage( array $args = array() ): array {
	return '' !== pressylo_get_page_url( 'coverage' ) ? Plugin::get_container()->get( PublicCoverage::class )->find_all( min( 24, max( 1, (int) ( $args['limit'] ?? 4 ) ) ) ) : array();
}

/**
 * Editions of the e-paper, the newest first: "title", "name", "date", "url",
 * "cover", "pdf_url" and "page_count". Empty when it is not used.
 *
 * @param array<string, mixed> $args "limit" (4).
 * @return list<array<string, mixed>>
 */
function pressylo_get_epaper_editions( array $args = array() ): array {
	return '' !== pressylo_get_page_url( 'epaper' ) ? Plugin::get_container()->get( PublicEpaper::class )->find_all( min( 24, max( 1, (int) ( $args['limit'] ?? 4 ) ) ) ) : array();
}

/**
 * Where an article stands in its special coverage: "title", "url", "number",
 * "previous", "next" and "articles". Empty when it belongs to none.
 *
 * @param WP_Post|int $post The article. 0 for the present one.
 * @return array<string, mixed>
 */
function pressylo_get_article_series( WP_Post|int $post = 0 ): array {
	/**
	 * The module for special coverage answers here.
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, mixed>|null $series Null for none.
	 * @param int                       $id     The article.
	 */
	$series = apply_filters( 'pressylo_article_series', null, pressylo_get_article_id( $post ) );
	return is_array( $series ) ? $series : array();
}

/**
 * What is breaking now: "id", "text", "url", "article_id" and "ends_at".
 *
 * @return list<array<string, mixed>>
 */
function pressylo_get_breaking_items(): array {
	return Plugin::get_container()->get( BreakingBar::class )->get_public_items();
}

/**
 * How breaking news moves: "motion" ("slide", "scroll" or "still"), "seconds"
 * for each headline, "speed" ("slow", "normal" or "fast") and "has_dot".
 *
 * @return array<string, mixed>
 */
function pressylo_get_breaking_look(): array {
	return Plugin::get_container()->get( BreakingBar::class )->get_look();
}

/**
 * Topics with the most new articles.
 *
 * @param array<string, mixed> $args "limit" (8).
 * @return list<array<string, mixed>>
 */
function pressylo_get_trending_topics( array $args = array() ): array {
	return Plugin::get_container()->get( ReaderLists::class )->get_trending_topics( min( 10, max( 1, (int) ( $args['limit'] ?? 8 ) ) ) );
}

/**
 * Public profile of an author.
 *
 * @param int $id The profile. 0 for the one of the present page.
 * @return array<string, mixed>
 */
function pressylo_get_author( int $id = 0 ): array {
	return ( $id ? Plugin::get_container()->get( PublicAuthors::class )->find( $id ) : Plugin::get_container()->get( ReaderLists::class )->get_author() ) ?? array();
}

/**
 * All authors with a public page, by name.
 *
 * @since 1.0.0
 *
 * @param array<string, mixed> $args "limit" (100).
 * @return list<array<string, mixed>>
 */
function pressylo_get_authors( array $args = array() ): array {
	return Plugin::get_container()->get( PublicAuthors::class )->find_all( max( 1, min( 200, (int) ( $args['limit'] ?? 100 ) ) ) );
}

/**
 * The way from the front page to the present page.
 *
 * @return list<array{label: string, url: string}>
 */
function pressylo_get_breadcrumbs(): array {
	return Plugin::get_container()->get( Breadcrumbs::class )->get();
}

/**
 * Who took a picture, and its caption.
 *
 * @param int $image_id The picture.
 * @return array<string, mixed>
 */
function pressylo_get_image_credit( int $image_id ): array {
	return Plugin::get_container()->get( PublicArticles::class )->get_image_credit( $image_id );
}

/**
 * Name, imprint, contact, profiles and important pages.
 *
 * @return array<string, mixed>
 */
function pressylo_get_publication(): array {
	return Plugin::get_container()->get( Publication::class )->get();
}

/**
 * Pictures and color of the publication. A missing picture is 0.
 *
 * @return array<string, mixed>
 */
function pressylo_get_brand(): array {
	$pictures   = Plugin::get_container()->get( Brand::class )->get_picture_ids();
	$appearance = Plugin::get_container()->get( Appearance::class );
	return array(
		'logo_id'           => $pictures['logo'],
		'logo_dark_id'      => $pictures['logo_dark'],
		'mark_id'           => $pictures['mark'],
		'accent_color'      => $appearance->get_accent_color(),
		'accent_color_dark' => $appearance->get_accent_color_dark(),
	);
}

/**
 * Today and tomorrow, as they stand below the name of a newspaper.
 *
 * @return array<string, mixed>
 */
function pressylo_get_date_line(): array {
	return Plugin::get_container()->get( DateLine::class )->get();
}

/**
 * What one of our own pages shows, e.g. "/latest/".
 *
 * Empty on all other pages.
 *
 * @return array<string, mixed>
 */
function pressylo_get_page(): array {
	$pages = Plugin::get_container()->get( PublicPages::class );
	$view  = $pages->get_current_view();
	return $view ? array(
		'key'   => $pages->get_current_key(),
		'title' => $view->title,
	) + $view->data : array();
}

/**
 * Address of one of our own pages. Empty when its module is off.
 *
 * @param string $key E.g. "latest".
 * @param string $path What comes behind it, e.g. "video".
 * @return string
 */
function pressylo_get_page_url( string $key, string $path = '' ): string {
	return Plugin::get_container()->get( PublicPages::class )->get_url( $key, $path );
}
