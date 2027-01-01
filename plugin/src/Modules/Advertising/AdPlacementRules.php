<?php
/**
 * Which ads may stand on a page.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

use Pressylo\Modules\Articles\AdMode;
use Pressylo\Modules\Articles\ArticleRecords;
use Pressylo\Modules\Articles\Corrections;
use Pressylo\Modules\Articles\StoryFormat;
use Pressylo\Modules\Taxonomy\Terms;
use Pressylo\Theme\PublicPages;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Nothing else decides it, so no theme can break a rule by mistake.
 */
final class AdPlacementRules {

	private const LEAST_ARTICLES = 3;
	private const LEAST_WORDS    = 150;

	/**
	 * The page that is being made.
	 *
	 * @var AdPage|null
	 */
	private ?AdPage $page = null;

	/**
	 * What is needed.
	 *
	 * @param AdSettings     $settings Switches of the publication.
	 * @param ArticleRecords $records  Choice of each article.
	 * @param PublicPages    $pages    Our own pages.
	 */
	public function __construct(
		private readonly AdSettings $settings,
		private readonly ArticleRecords $records,
		private readonly PublicPages $pages,
	) {
	}

	/**
	 * The page that is being made. Its kind is empty when it may have no ads.
	 */
	public function get_page(): AdPage {
		return $this->page ??= $this->describe();
	}

	/**
	 * Whether a kind of ad may stand here.
	 *
	 * @param PriorityTier $tier Which kind.
	 * @param string       $slot The place.
	 */
	public function allows( PriorityTier $tier, string $slot ): bool {
		$page = $this->get_page();
		if ( '' === $page->kind || ( 'page' === $page->kind && ! str_starts_with( $slot, 'own_' ) ) ) {
			return false;
		}
		return PriorityTier::Network !== $tier || $page->allows_networks;
	}

	/**
	 * Finds out which page it is.
	 */
	private function describe(): AdPage {
		global $wp_query;
		$language = strtolower( substr( get_bloginfo( 'language' ), 0, 2 ) );
		$has_list = $wp_query->post_count >= self::LEAST_ARTICLES;
		if ( ! $this->settings->read()['is_active'] || is_admin() || is_feed() || is_404() || is_preview() || is_embed() || is_customize_preview() ) {
			return new AdPage( '' );
		}
		$own = $this->pages->get_current_key();
		return match ( true ) {
			'latest' === $own                       => new AdPage( 'list', language: $language, allows_networks: $has_list ),
			'coverage' === $own                     => new AdPage( 'coverage', language: $language, allows_networks: $has_list, coverage_id: (int) ( $this->pages->get_current_view()->data['package']['id'] ?? 0 ) ),
			in_array( $own, array( 'epaper', 'classifieds' ), true ) => new AdPage( 'list', language: $language ),
			// Corrections, tips and the like.
			'' !== $own                             => new AdPage( '' ),
			is_front_page()                         => new AdPage( 'front', language: $language, allows_networks: true ),
			is_singular( 'post' )                   => $this->describe_article( (int) get_queried_object_id(), $language ),
			is_page()                               => $this->describe_static_page( (int) get_queried_object_id(), $language ),
			0 === $wp_query->post_count             => new AdPage( '' ),
			is_category()                           => $this->describe_section( (int) get_queried_object_id(), $language, $has_list ),
			is_tag()                                => new AdPage( 'topic', 0, array(), array( (int) get_queried_object_id() ), $language, $has_list ),
			is_author()                             => new AdPage( 'author', language: $language, allows_networks: $has_list ),
			is_search(), is_date(), is_home()       => new AdPage( 'list', language: $language, allows_networks: is_home() && $has_list ),
			default                                 => new AdPage( '' ),
		};
	}

	/**
	 * An article.
	 *
	 * @param int    $id       The article.
	 * @param string $language Language of the website.
	 */
	private function describe_article( int $id, string $language ): AdPage {
		$post = get_post( $id );
		if ( ! $post instanceof WP_Post || 'publish' !== $post->post_status || post_password_required( $post ) ) {
			return new AdPage( '' );
		}
		$row      = $this->records->get( $post );
		$sections = self::add_parents( self::get_term_ids( $id, Terms::SECTION ) );
		$wanted   = AdMode::tryFrom( $row['ad_mode'] ) ?? AdMode::All;
		// Ad networks do not allow their ads beside what nobody has read.
		$mode = $this->get_strictest( AdMode::All === $wanted && '' !== $row['review_limits'] ? AdMode::OwnOnly : $wanted, $sections );
		if ( AdMode::None === $mode || null !== $row['retracted_at'] || ( $row['is_sponsored'] && ! $row['sponsor_id'] ) ) {
			return new AdPage( '' );
		}
		return new AdPage(
			StoryFormat::LiveBlog->value === $row['story_format'] ? 'live_blog' : 'article',
			$id,
			$sections,
			self::get_term_ids( $id, Terms::TOPIC ),
			$language,
			AdMode::All === $mode && ! $row['is_sponsored'] && $row['word_count'] >= self::LEAST_WORDS,
			$row['is_sponsored'] ? $row['sponsor_id'] : 0
		);
	}

	/**
	 * A page such as "About us" has only places that the ad team put there.
	 *
	 * @param int    $id       The page.
	 * @param string $language Language of the website.
	 */
	private function describe_static_page( int $id, string $language ): AdPage {
		return new AdPage( post_password_required( $id ) || (int) get_option( 'wp_page_for_privacy_policy' ) === $id ? '' : 'page', language: $language );
	}

	/**
	 * A section.
	 *
	 * @param int    $id       The section.
	 * @param string $language Language of the website.
	 * @param bool   $has_list Whether it has enough articles.
	 */
	private function describe_section( int $id, string $language, bool $has_list ): AdPage {
		$sections = self::add_parents( array( $id ) );
		$mode     = $this->get_strictest( AdMode::All, $sections );
		return AdMode::None === $mode ? new AdPage( '' ) : new AdPage( 'section', 0, $sections, array(), $language, $has_list && AdMode::All === $mode );
	}

	/**
	 * The strictest choice counts.
	 *
	 * @param AdMode    $mode     Choice of the article.
	 * @param list<int> $sections Its sections.
	 */
	private function get_strictest( AdMode $mode, array $sections ): AdMode {
		$settings = $this->settings->read();
		return match ( true ) {
			AdMode::None === $mode, (bool) array_intersect( $sections, $settings['no_ads_section_ids'] )      => AdMode::None,
			AdMode::OwnOnly === $mode, (bool) array_intersect( $sections, $settings['own_only_section_ids'] ) => AdMode::OwnOnly,
			default                                                                                         => AdMode::All,
		};
	}

	/**
	 * Sections or topics of an article.
	 *
	 * @param int    $id       The article.
	 * @param string $taxonomy Which of them.
	 * @return list<int>
	 */
	private static function get_term_ids( int $id, string $taxonomy ): array {
		$terms = get_the_terms( $id, $taxonomy );
		return is_array( $terms ) ? array_values( array_column( $terms, 'term_id' ) ) : array();
	}

	/**
	 * Sections with those above them.
	 *
	 * @param list<int> $ids Sections.
	 * @return list<int>
	 */
	private static function add_parents( array $ids ): array {
		$all = $ids;
		foreach ( $ids as $id ) {
			$all = array_merge( $all, get_ancestors( $id, Terms::SECTION, 'taxonomy' ) );
		}
		return array_values( array_unique( $all ) );
	}
}
