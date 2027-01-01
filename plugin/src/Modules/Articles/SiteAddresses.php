<?php
/**
 * Addresses of articles, sections and topics.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

use Pressylo\Core\Installation;
use Pressylo\Modules\Taxonomy\Terms;
use Pressylo\Platform\Newsroom\NewsroomAddress;
use Pressylo\Theme\PublicPages;
use WP_Post;
use WP_Term;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * "/country/dhaka/48213/new-bridge/": section, number and words. It uses the
 * patterns of WordPress, so everything that knows WordPress knows them. Every
 * other address of the same article leads to the right one.
 */
final class SiteAddresses {

	/**
	 * Name of the option: "style", and "old_patterns" and "old_topic_bases" of earlier addresses.
	 */
	private const OPTION = 'pressylo_addresses';

	private const TOPIC_BASE = 'topic';

	/** What WordPress itself proposes. */
	private const STANDARD_PATTERN = '/%year%/%monthnum%/%day%/%postname%/';

	private const MOST_OLD_ONES = 5;

	/**
	 * Earlier paths of a section, e.g. "country/dhaka". Kept with the section.
	 */
	private const OLD_PATH = 'pressylo_old_path';

	/**
	 * What a part of a pattern of WordPress looks like.
	 */
	private const PARTS = array(
		'%year%'     => '(?<year>[0-9]{4})',
		'%monthnum%' => '(?<month>[0-9]{1,2})',
		'%day%'      => '(?<day>[0-9]{1,2})',
		'%hour%'     => '[0-9]{1,2}',
		'%minute%'   => '[0-9]{1,2}',
		'%second%'   => '[0-9]{1,2}',
		'%post_id%'  => '(?<number>[0-9]+)',
		'%postname%' => '(?<words>[^/]+)',
		'%category%' => '.+?',
		'%author%'   => '[^/]+',
	);

	/**
	 * What is needed.
	 *
	 * @param ArticleRecords  $records      Tells the main section.
	 * @param NewsroomAddress $newsroom     No section takes its address.
	 * @param Installation    $installation Knows the address of the area for readers.
	 */
	public function __construct(
		private readonly ArticleRecords $records,
		private readonly NewsroomAddress $newsroom,
		private readonly Installation $installation,
	) {
	}

	/**
	 * Connects it with WordPress, when the owner wants our addresses.
	 */
	public function register(): void {
		if ( ! $this->is_active() ) {
			return;
		}
		add_filter( 'post_link_category', $this->choose_section( ... ), 10, 3 );
		add_filter( 'post_link', $this->leave_out_missing_words( ... ), 10, 2 );
		add_filter( 'term_link', $this->write_section_address( ... ), 10, 3 );
		add_filter( 'pre_get_shortlink', self::write_short_address( ... ), 10, 2 );
		add_filter( 'request', self::use_only_the_number( ... ) );
		add_filter( 'wp_insert_post_data', $this->add_words( ... ), 20, 2 );
		add_action( 'template_redirect', $this->forward( ... ), 5 );
		add_filter( 'wp_insert_term_data', fn( array $data, string $taxonomy, array $values ): array => Terms::SECTION === $taxonomy ? $this->choose_free_slug( $data, (int) ( $values['parent'] ?? 0 ), 0 ) : $data, 10, 3 );
		add_filter( 'wp_update_term_data', fn( array $data, int $id, string $taxonomy, array $values ): array => Terms::SECTION === $taxonomy ? $this->choose_free_slug( $data, (int) ( $values['parent'] ?? 0 ), $id ) : $data, 10, 4 );
		add_filter( 'wp_unique_post_slug', static fn( string $slug, int $id, string $status, string $type, int $parent_id ): string => 'page' === $type && 0 === $parent_id && self::has_section( $slug, 0 ) ? "{$slug}-2" : $slug, 11, 5 );
		$paths = array();
		add_action(
			'edit_terms',
			static function ( int $id, string $taxonomy ) use ( &$paths ): void {
				$section = Terms::SECTION === $taxonomy ? get_term( $id, $taxonomy ) : null;
				if ( $section instanceof WP_Term ) {
					$paths[ $id ] = self::get_section_path( $section );
				}
			},
			10,
			2
		);
		add_action(
			'edited_' . Terms::SECTION,
			static function ( int $id ) use ( &$paths ): void {
				$section = get_term( $id, Terms::SECTION );
				$path    = $paths[ $id ] ?? '';
				if ( $section instanceof WP_Term && '' !== $path && self::get_section_path( $section ) !== $path ) {
					self::keep_path( $id, $path );
				}
			}
		);
		add_action(
			'pre_delete_term',
			static function ( int $id, string $taxonomy ): void {
				if ( Terms::SECTION === $taxonomy ) {
					self::keep_paths_of_deleted( $id );
				}
			},
			10,
			2
		);
	}

	/**
	 * Remembers an old path of a section.
	 *
	 * @param int    $id   The section.
	 * @param string $path Its path before.
	 */
	private static function keep_path( int $id, string $path ): void {
		if ( ! in_array( $path, (array) get_term_meta( $id, self::OLD_PATH, false ), true ) ) {
			add_term_meta( $id, self::OLD_PATH, $path );
		}
	}

	/**
	 * Readers of a deleted section go where its articles went. The sections
	 * below it move up and get another path as well.
	 *
	 * @param int $id The section.
	 */
	private static function keep_paths_of_deleted( int $id ): void {
		$section = get_term( $id, Terms::SECTION );
		$target  = Terms::find_replacement( $id, Terms::SECTION );
		if ( ! $section instanceof WP_Term || ! $target ) {
			return;
		}
		$below = get_term_children( $id, Terms::SECTION );
		foreach ( is_array( $below ) ? $below : array() as $child_id ) {
			$child = get_term( $child_id, Terms::SECTION );
			if ( $child instanceof WP_Term ) {
				self::keep_path( $child->term_id, self::get_section_path( $child ) );
			}
		}
		foreach ( array( self::get_section_path( $section ), ...array_filter( (array) get_term_meta( $id, self::OLD_PATH, false ), is_string( ... ) ) ) as $path ) {
			self::keep_path( $target, $path );
		}
	}

	/**
	 * What is used now. A choice in the settings of WordPress counts as well.
	 */
	public function get_style(): AddressStyle {
		$pattern = (string) get_option( 'permalink_structure' );
		$chosen  = AddressStyle::tryFrom( $this->read()['style'] ) ?? AddressStyle::WordPress;
		if ( '' !== $pattern && $chosen->get_pattern() === $pattern ) {
			return $chosen;
		}
		foreach ( AddressStyle::cases() as $style ) {
			if ( '' !== $pattern && $style->get_pattern() === $pattern ) {
				return $style;
			}
		}
		return AddressStyle::WordPress;
	}

	/**
	 * Whether addresses are ours.
	 */
	public function is_active(): bool {
		return AddressStyle::WordPress !== $this->get_style();
	}

	/**
	 * Changes all addresses at once. Old ones lead to the new ones.
	 *
	 * @param AddressStyle $style The new form.
	 */
	public function change_style( AddressStyle $style ): void {
		global $wp_rewrite;
		$stored  = $this->read();
		$pattern = (string) get_option( 'permalink_structure' );
		if ( $style === $this->get_style() ) {
			return;
		}
		$is_first = ! $this->is_active();
		if ( $is_first && '' !== $pattern ) {
			array_unshift( $stored['old_patterns'], $pattern );
			$topic_base = trim( (string) get_option( 'tag_base' ), '/' );
			array_unshift( $stored['old_topic_bases'], '' === $topic_base ? 'tag' : $topic_base );
		}
		$new_pattern = $style->get_pattern();
		if ( '' === $new_pattern ) {
			// Back to what the site had before Pressylo.
			$new_pattern = array_shift( $stored['old_patterns'] ) ?? self::STANDARD_PATTERN;
			$topic_base  = array_shift( $stored['old_topic_bases'] ) ?? '';
			$topic_base  = 'tag' === $topic_base ? '' : $topic_base;
		} else {
			$topic_base = self::TOPIC_BASE;
		}
		update_option(
			self::OPTION,
			array(
				'style'           => $style->value,
				'old_patterns'    => array_slice( array_values( array_unique( $stored['old_patterns'] ) ), 0, self::MOST_OLD_ONES ),
				'old_topic_bases' => array_slice( array_values( array_unique( $stored['old_topic_bases'] ) ), 0, self::MOST_OLD_ONES ),
			),
			true
		);
		$wp_rewrite->set_permalink_structure( $new_pattern );
		$wp_rewrite->set_tag_base( $topic_base );
		// The rules are made again by the next request, when all plugins have added theirs.
		update_option( 'rewrite_rules', '' );
		if ( '' !== $style->get_pattern() ) {
			$this->free_section_addresses();
		}
	}

	/**
	 * Without "/category" a section could have the address of a page.
	 */
	private function free_section_addresses(): void {
		$sections = get_terms(
			array(
				'taxonomy'   => Terms::SECTION,
				'parent'     => 0,
				'hide_empty' => false,
			)
		);
		foreach ( is_array( $sections ) ? $sections : array() as $section ) {
			if ( $section instanceof WP_Term ) {
				$free = $this->choose_free_slug( array( 'slug' => $section->slug ), 0, $section->term_id )['slug'];
				if ( $free !== $section->slug ) {
					wp_update_term( $section->term_id, Terms::SECTION, array( 'slug' => $free ) );
				}
			}
		}
	}

	/**
	 * A slug that nothing else at the top of the website uses.
	 *
	 * @param array<string, mixed> $data      What WordPress saves.
	 * @param int                  $parent_id Section above it. Only the top is shared with pages.
	 * @param int                  $id        The section. 0 for a new one.
	 * @return array<string, mixed>
	 */
	private function choose_free_slug( array $data, int $parent_id, int $id ): array {
		$slug = (string) ( $data['slug'] ?? '' );
		if ( '' === $slug ) {
			return $data;
		}
		if ( ctype_digit( $slug ) ) {
			// Only numbers would look like an article.
			$slug = "section-{$slug}";
		}
		$wanted = $slug;
		$number = 1;
		$taken  = $this->get_own_addresses();
		while ( 0 === $parent_id && ( in_array( $slug, $taken, true ) || get_page_by_path( $slug ) || ( $slug !== $data['slug'] && self::has_section( $slug, $id ) ) ) ) {
			++$number;
			$slug = "{$wanted}-{$number}";
		}
		$data['slug'] = $slug;
		return $data;
	}

	/**
	 * First parts of all addresses that Pressylo uses.
	 *
	 * @return list<string>
	 */
	public function get_own_addresses(): array {
		return array_values( array_unique( array( ...PublicPages::RESERVED, ...$this->newsroom->get_all_bases(), ...$this->installation->get_account_bases() ) ) );
	}

	/**
	 * Whether a section at the top has this slug.
	 *
	 * @param string $slug      The slug.
	 * @param int    $except_id Not this one.
	 */
	public static function has_section( string $slug, int $except_id ): bool {
		$section = get_term_by( 'slug', $slug, Terms::SECTION );
		return $section instanceof WP_Term && $section->term_id !== $except_id && 0 === $section->parent;
	}

	/**
	 * Our addresses for a new website. A site with articles keeps its own until somebody decides.
	 */
	public function choose_for_new_site(): void {
		if ( false !== get_option( self::OPTION ) || '' === (string) get_option( 'permalink_structure' ) ) {
			return;
		}
		update_option( self::OPTION, array( 'style' => AddressStyle::WordPress->value ), true );
		// WordPress begins with one post and one page. More of them means that people know the addresses.
		if ( (int) ( wp_count_posts()->publish ?? 0 ) <= 1 && (int) ( wp_count_posts( 'page' )->publish ?? 0 ) <= 1 ) {
			$this->change_style( AddressStyle::SectionNumberWords );
		}
	}

	/**
	 * An address for a preview, e.g. "/country/48213/new-bridge/".
	 *
	 * @param AddressStyle $style The form.
	 * @param WP_Post|null $post  A published article, when there is one.
	 */
	public function write_example( AddressStyle $style, ?WP_Post $post ): string {
		if ( AddressStyle::WordPress === $style ) {
			return $this->write_own_example( $post );
		}
		$number   = $post->ID ?? 48213;
		$headline = $post->post_title ?? __( 'New bridge opens', 'pressylo' );
		$section  = $post ? get_term( $this->records->get( $post )['main_section_id'], Terms::SECTION ) : null;
		$path     = $section instanceof WP_Term ? self::get_section_path( $section ) : 'news';
		$words    = AddressStyle::OwnScript === $style ? urldecode( sanitize_title( $headline ) ) : AddressWords::create( $headline );
		return "/{$path}/{$number}/" . ( AddressStyle::SectionNumber === $style || '' === $words ? '' : "{$words}/" );
	}

	/**
	 * The same for the addresses that the website had before ours.
	 *
	 * @param WP_Post|null $post A published article, when there is one.
	 */
	private function write_own_example( ?WP_Post $post ): string {
		$pattern = $this->is_active() ? ( $this->read()['old_patterns'][0] ?? self::STANDARD_PATTERN ) : (string) get_option( 'permalink_structure' );
		$number  = (string) ( $post->ID ?? 48213 );
		if ( '' === $pattern ) {
			return "/?p={$number}";
		}
		$day     = $post ? get_post_datetime( $post ) : false;
		$day     = $day ? $day : current_datetime();
		$section = $post ? get_term( $this->records->get( $post )['main_section_id'], Terms::SECTION ) : null;
		return strtr(
			$pattern,
			array(
				'%year%'     => $day->format( 'Y' ),
				'%monthnum%' => $day->format( 'm' ),
				'%day%'      => $day->format( 'd' ),
				'%hour%'     => $day->format( 'H' ),
				'%minute%'   => $day->format( 'i' ),
				'%second%'   => $day->format( 's' ),
				'%post_id%'  => $number,
				'%postname%' => urldecode( $post->post_name ?? sanitize_title( __( 'New bridge opens', 'pressylo' ) ) ),
				'%category%' => $section instanceof WP_Term ? self::get_section_path( $section ) : 'news',
				'%author%'   => $post ? (string) get_the_author_meta( 'user_nicename', (int) $post->post_author ) : 'anna',
			)
		);
	}

	/**
	 * What is stored.
	 *
	 * @return array{style: string, old_patterns: list<string>, old_topic_bases: list<string>}
	 */
	private function read(): array {
		$stored = get_option( self::OPTION, array() );
		$stored = is_array( $stored ) ? $stored : array();
		$list   = static fn( string $key ): array => array_values( array_filter( (array) ( $stored[ $key ] ?? array() ), is_string( ... ) ) );
		return array(
			'style'           => (string) ( $stored['style'] ?? '' ),
			'old_patterns'    => $list( 'old_patterns' ),
			'old_topic_bases' => $list( 'old_topic_bases' ),
		);
	}

	/**
	 * The main section stands in the address.
	 *
	 * @param mixed   $section  What WordPress has chosen.
	 * @param mixed   $sections All sections.
	 * @param WP_Post $post     The article.
	 */
	private function choose_section( mixed $section, mixed $sections, WP_Post $post ): mixed { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundInExtendedClassBeforeLastUsed, Generic.CodeAnalysis.UnusedFunctionParameter.FoundBeforeLastUsed -- From WordPress.
		$main = get_term( $this->records->get( $post )['main_section_id'], Terms::SECTION );
		return $main instanceof WP_Term ? $main : $section;
	}

	/**
	 * An article without words has only its number.
	 *
	 * @param string  $url  The address.
	 * @param WP_Post $post The article.
	 */
	private function leave_out_missing_words( string $url, WP_Post $post ): string {
		return $post->post_name === (string) $post->ID ? str_replace( "/{$post->ID}/{$post->ID}", "/{$post->ID}", $url ) : $url;
	}

	/**
	 * A section has no word before it.
	 *
	 * @param string  $url      The address.
	 * @param WP_Term $term     A term.
	 * @param string  $taxonomy Its kind.
	 */
	private function write_section_address( string $url, WP_Term $term, string $taxonomy ): string {
		return Terms::SECTION === $taxonomy ? home_url( user_trailingslashit( '/' . self::get_section_path( $term ), 'category' ) ) : $url;
	}

	/**
	 * The section with all above it, e.g. "country/dhaka".
	 *
	 * @param WP_Term $section A section.
	 */
	private static function get_section_path( WP_Term $section ): string {
		$path = $section->slug;
		foreach ( get_ancestors( $section->term_id, Terms::SECTION, 'taxonomy' ) as $id ) {
			$above = get_term( $id, Terms::SECTION );
			$path  = $above instanceof WP_Term ? "{$above->slug}/{$path}" : $path;
		}
		return $path;
	}

	/**
	 * Section and words of an address may be old or wrong. And WordPress takes
	 * "/country/page/2/" for article 2 in the section "country/page".
	 *
	 * @param array<string, mixed> $wanted What the address says.
	 * @return array<string, mixed>
	 */
	private static function use_only_the_number( array $wanted ): array {
		global $wp_rewrite;
		$ending = "/{$wp_rewrite->pagination_base}";
		$path   = (string) ( $wanted['category_name'] ?? '' );
		if ( ! empty( $wanted['p'] ) && empty( $wanted['name'] ) && str_ends_with( $path, $ending ) ) {
			return array(
				'category_name' => substr( $path, 0, -strlen( $ending ) ),
				'paged'         => $wanted['p'],
			) + array_diff_key( $wanted, array( 'p' => '' ) );
		}
		if ( ! empty( $wanted['p'] ) && isset( $wanted['category_name'] ) ) {
			unset( $wanted['category_name'], $wanted['name'] );
		}
		return $wanted;
	}

	/**
	 * Words in Latin letters for an article that gets its address now. Words
	 * that somebody has written, or that were public before, stay.
	 *
	 * @param array<string, mixed> $values   What WordPress saves.
	 * @param array<string, mixed> $original What it was given.
	 * @return array<string, mixed>
	 */
	private function add_words( array $values, array $original ): array {
		if ( 'post' !== ( $values['post_type'] ?? '' ) || '' === ( $values['post_name'] ?? '' ) || '' !== (string) ( $original['post_name'] ?? '' ) || AddressStyle::OwnScript === $this->get_style() ) {
			return $values;
		}
		$words = AddressWords::create( wp_unslash( (string) $values['post_title'] ) );
		if ( '' !== $words ) {
			$values['post_name'] = wp_unique_post_slug( $words, (int) ( $original['ID'] ?? 0 ), (string) $values['post_status'], 'post', 0 );
		} elseif ( ! empty( $original['ID'] ) ) {
			$values['post_name'] = (string) $original['ID'];
		}
		return $values;
	}

	/**
	 * The address without its words, for people who share it. The number finds
	 * the article, and forward() leads to the full address.
	 *
	 * @param mixed $address False, or what another plugin has chosen.
	 * @param mixed $id      The article. 0 for the present one.
	 * @return mixed
	 */
	private static function write_short_address( mixed $address, mixed $id ): mixed {
		$post = false === $address ? get_post( (int) $id ? (int) $id : null ) : null;
		if ( ! $post instanceof WP_Post || 'post' !== $post->post_type || 'publish' !== $post->post_status ) {
			return $address;
		}
		return preg_match( "~^(.*?/{$post->ID})(?:/[^/?#]*)?/?$~", (string) get_permalink( $post ), $found ) ? $found[1] : $address;
	}

	/**
	 * Leads every other address to the right one, for ever.
	 */
	private function forward(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- The link itself is checked by the preview.
		if ( isset( $_GET[ PreviewPage::PARAMETER ] ) || is_preview() || is_feed() || is_embed() || is_trackback() || is_robots() ) {
			return;
		}
		$target = null;
		$object = get_queried_object();
		if ( is_single() && $object instanceof WP_Post && 'post' === $object->post_type ) {
			$target = (string) get_permalink( $object );
			$part   = max( (int) get_query_var( 'page' ), (int) get_query_var( 'cpage' ) );
			if ( $part > 0 ) {
				// Parts of an article and of its comments have an address of their own.
				return;
			}
		} elseif ( is_category() && $object instanceof WP_Term ) {
			$first  = get_term_link( $object );
			$first  = is_string( $first ) ? $first : '';
			$target = is_paged() ? get_pagenum_link( (int) get_query_var( 'paged' ), false ) : $first;
			$target = str_starts_with( $target, $first ) ? $target : $first;
		}
		$here = self::read_path();
		if ( is_string( $target ) && self::get_path( $target ) === $here ) {
			return;
		}
		$old = $this->find_old_address( $here );
		$old = '' === $old && is_404() ? self::find_moved_section( $here ) : $old;
		if ( '' !== $old ) {
			$target = $old;
		}
		if ( is_string( $target ) && '' !== $target && self::get_path( $target ) !== $here ) {
			$query = isset( $_SERVER['QUERY_STRING'] ) && ! isset( $_GET['p'] ) && ! isset( $_GET['cat'] ) ? sanitize_text_field( wp_unslash( $_SERVER['QUERY_STRING'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only passed on.
			wp_safe_redirect( $target . ( '' === $query ? '' : "?{$query}" ), 301, 'Pressylo' );
			exit;
		}
	}

	/**
	 * Path of this request inside the website.
	 */
	private static function read_path(): string {
		$address = isset( $_SERVER['REQUEST_URI'] ) && is_string( $_SERVER['REQUEST_URI'] ) ? sanitize_url( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		return self::get_path( $address );
	}

	/**
	 * Path of an address, always in the same form.
	 *
	 * @param string $url An address.
	 */
	private static function get_path( string $url ): string {
		return '/' . trim( rawurldecode( (string) wp_parse_url( $url, PHP_URL_PATH ) ), '/' );
	}

	/**
	 * The present address for one from before the last change.
	 *
	 * @param string $path Path of the request.
	 * @return string Empty when it is none.
	 */
	private function find_old_address( string $path ): string {
		$stored = $this->read();
		$path   = self::leave_out_home( $path );
		foreach ( $stored['old_patterns'] as $pattern ) {
			$rule = strtr( preg_quote( '/' . trim( $pattern, '/' ), '~' ), self::PARTS );
			if ( 1 !== preg_match( "~^{$rule}$~u", $path, $found ) ) {
				continue;
			}
			$post = $this->find_by_old_address( $found );
			if ( $post ) {
				return (string) get_permalink( $post );
			}
		}
		foreach ( $stored['old_topic_bases'] as $base ) {
			if ( str_starts_with( $path, "/{$base}/" ) ) {
				$topic = get_term_by( 'slug', sanitize_title( substr( $path, strlen( $base ) + 2 ) ), Terms::TOPIC );
				$url   = $topic instanceof WP_Term ? get_term_link( $topic ) : '';
				return is_string( $url ) ? $url : '';
			}
		}
		return '';
	}

	/**
	 * Path without the folder of the website.
	 *
	 * @param string $path Path of the request.
	 */
	private static function leave_out_home( string $path ): string {
		$home = rtrim( self::get_path( home_url( '/' ) ), '/' );
		return '' !== $home && str_starts_with( $path, "{$home}/" ) ? substr( $path, strlen( $home ) ) : $path;
	}

	/**
	 * Where a section is that was renamed or moved, or one above it.
	 *
	 * @param string $path Path of the request.
	 * @return string Empty when there is none.
	 */
	private static function find_moved_section( string $path ): string {
		$parts = explode( '/', trim( self::leave_out_home( $path ), '/' ) );
		if ( count( $parts ) > 12 ) {
			return '';
		}
		$olds = array();
		for ( $count = count( $parts ); $count > 0; $count-- ) {
			$olds[] = implode( '/', array_slice( $parts, 0, $count ) );
		}
		$sections = get_terms(
			array(
				'taxonomy'   => Terms::SECTION,
				'hide_empty' => false,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Only for a missing address, and few sections have one.
				'meta_query' => array(
					array(
						'key'     => self::OLD_PATH,
						'value'   => $olds,
						'compare' => 'IN',
					),
				),
			)
		);
		$best     = '';
		$url      = '';
		foreach ( is_array( $sections ) ? $sections : array() as $section ) {
			foreach ( $section instanceof WP_Term ? (array) get_term_meta( $section->term_id, self::OLD_PATH, false ) : array() as $old ) {
				if ( is_string( $old ) && in_array( $old, $olds, true ) && strlen( $old ) > strlen( $best ) ) {
					$best = $old;
					$rest = substr( implode( '/', $parts ), strlen( $old ) );
					$url  = home_url( user_trailingslashit( '/' . self::get_section_path( $section ) . $rest, 'category' ) );
				}
			}
		}
		return $url;
	}

	/**
	 * The published article that an old address meant.
	 *
	 * @param array<array-key, string> $found Parts of the address.
	 */
	private function find_by_old_address( array $found ): ?WP_Post {
		if ( isset( $found['number'] ) ) {
			$post = get_post( (int) $found['number'] );
			return $post instanceof WP_Post && 'post' === $post->post_type && 'publish' === $post->post_status ? $post : null;
		}
		if ( ! isset( $found['words'] ) ) {
			return null;
		}
		$query = array(
			'name'             => sanitize_title( $found['words'] ),
			'post_type'        => 'post',
			'post_status'      => 'publish',
			'numberposts'      => 1,
			'suppress_filters' => false,
		);
		foreach ( array(
			'year'  => 'year',
			'month' => 'monthnum',
			'day'   => 'day',
		) as $part => $name ) {
			if ( isset( $found[ $part ] ) ) {
				$query[ $name ] = (int) $found[ $part ];
			}
		}
		$post = get_posts( $query )[0] ?? null;
		return $post instanceof WP_Post ? $post : null;
	}
}
