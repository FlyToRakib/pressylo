<?php
/**
 * One function for each thing that templates need. It comes from the plugin
 * Pressylo when that is active, otherwise from WordPress.
 *
 * @package Pressylo_Daily
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether the plugin is there.
 */
function pressylo_daily_has_plugin(): bool {
	return function_exists( 'pressylo_get_article' );
}

/**
 * One article.
 *
 * @param int $id The article. 0 for the present one.
 * @return array<string, mixed> Empty when it is not public.
 */
function pressylo_daily_get_article( int $id = 0 ): array {
	$id = $id ? $id : (int) get_the_ID();
	return pressylo_daily_has_plugin() ? pressylo_get_article( $id ) : pressylo_daily_make_article( $id );
}

/**
 * Loads everything for a list at once.
 *
 * @param list<int> $ids Articles.
 */
function pressylo_daily_prime( array $ids ): void {
	if ( ! $ids ) {
		return;
	}
	if ( pressylo_daily_has_plugin() ) {
		pressylo_prime_articles( $ids );
		return;
	}
	_prime_post_caches( $ids );
	$pictures = array_filter( array_map( static fn( int $id ): int => (int) get_post_thumbnail_id( $id ), $ids ) );
	_prime_post_caches( $pictures, false );
}

/**
 * Zones of the front page.
 *
 * @return array{layout: string, zones: array<string, array<string, mixed>>}
 */
function pressylo_daily_get_front_page(): array {
	return pressylo_daily_prepare_page( pressylo_daily_has_plugin() ? pressylo_get_front_page() : pressylo_daily_make_front_page() );
}

/**
 * Zones at the top of a section page.
 *
 * @param int $section_id The section.
 * @return array{layout: string, zones: array<string, array<string, mixed>>}
 */
function pressylo_daily_get_section_page( int $section_id ): array {
	return pressylo_daily_has_plugin() ? pressylo_daily_prepare_page( pressylo_get_section_page( $section_id ) ) : array(
		'layout' => '',
		'zones'  => array(),
	);
}

/**
 * Loads all articles of a page together and remembers headlines that editors
 * wrote only for this page.
 *
 * @param array{layout: string, zones: array<string, array<string, mixed>>} $page The page.
 * @return array{layout: string, zones: array<string, array<string, mixed>>}
 */
function pressylo_daily_prepare_page( array $page ): array {
	pressylo_daily_prime( array_values( array_merge( array(), ...array_values( array_column( $page['zones'], 'articles' ) ) ) ) );
	pressylo_daily_get_own_headline( 0, array_replace( array(), ...array_values( array_column( $page['zones'], 'headlines' ) ) ) );
	return $page;
}

/**
 * Headline that an article has only on this page.
 *
 * @param int                $id   The article.
 * @param array<int, string> $more New headlines to remember.
 * @return string Empty for the normal one.
 */
function pressylo_daily_get_own_headline( int $id, array $more = array() ): string {
	static $headlines = array();
	$headlines        = array_replace( $headlines, $more );
	return $headlines[ $id ] ?? '';
}

/**
 * Newest articles.
 *
 * @param int $limit      How many.
 * @param int $section_id Only from this section. 0 for all.
 * @return list<int>
 */
function pressylo_daily_get_latest( int $limit, int $section_id = 0 ): array {
	return pressylo_daily_has_plugin() ? pressylo_get_latest_articles(
		array(
			'limit'      => $limit,
			'section_id' => $section_id,
		)
	) : pressylo_daily_find_articles( array( 'posts_per_page' => $limit ) + ( $section_id ? array( 'cat' => $section_id ) : array() ) );
}

/**
 * The most read articles, or the newest when nobody counts readers.
 *
 * @param int $limit How many.
 * @return array{label: string, articles: list<int>, is_counted: bool}
 */
function pressylo_daily_get_most_read( int $limit = 5 ): array {
	$ids = function_exists( 'pressylo_get_most_read' ) ? pressylo_get_most_read( array( 'limit' => $limit ) ) : array();
	return array(
		'label'      => $ids ? __( 'Most read', 'pressylo-daily' ) : __( 'Latest', 'pressylo-daily' ),
		'articles'   => $ids ? $ids : pressylo_daily_get_latest( $limit ),
		'is_counted' => (bool) $ids,
	);
}

/**
 * More about the same.
 *
 * @param int $id    The article.
 * @param int $limit How many.
 * @return list<int>
 */
function pressylo_daily_get_related( int $id, int $limit = 4 ): array {
	if ( pressylo_daily_has_plugin() ) {
		return pressylo_get_related_articles( $id, $limit );
	}
	$section = get_the_category( $id )[0] ?? null;
	return $section ? array_slice( array_values( array_diff( pressylo_daily_get_latest( $limit + 1, $section->term_id ), array( $id ) ) ), 0, $limit ) : array();
}

/**
 * Who wrote an article.
 *
 * @param int $id The article.
 * @return list<array<string, mixed>>
 */
function pressylo_daily_get_byline( int $id ): array {
	if ( pressylo_daily_has_plugin() ) {
		return pressylo_get_byline( $id );
	}
	$author_id = (int) get_post_field( 'post_author', $id );
	$name      = get_the_author_meta( 'display_name', $author_id );
	return '' === $name ? array() : array(
		array(
			'id'         => 0,
			'name'       => $name,
			'url'        => get_author_posts_url( $author_id ),
			'role_label' => '',
			'job_title'  => '',
			'photo_id'   => 0,
		),
	);
}

/**
 * The author of the present page.
 *
 * @return array<string, mixed>
 */
function pressylo_daily_get_author(): array {
	if ( pressylo_daily_has_plugin() ) {
		return pressylo_get_author();
	}
	$user = get_queried_object();
	return $user instanceof WP_User ? array(
		'name'      => $user->display_name,
		'job_title' => '',
		'biography' => $user->description,
		'expertise' => '',
		'photo_id'  => 0,
		'email'     => '',
		'links'     => array(),
	) : array();
}

/**
 * An author by profile.
 *
 * @param int $id The profile.
 * @return array<string, mixed>
 */
function pressylo_daily_get_author_profile( int $id ): array {
	return $id && pressylo_daily_has_plugin() ? pressylo_get_author( $id ) : array();
}

/**
 * Logo and colors.
 *
 * @return array<string, int|string>
 */
function pressylo_daily_get_brand(): array {
	if ( pressylo_daily_has_plugin() ) {
		return pressylo_get_brand();
	}
	$accent = pressylo_daily_sanitize_color( pressylo_daily_get_setting( 'accent_color' ) );
	$accent = is_string( $accent ) ? $accent : PRESSYLO_DAILY_STYLES['classic_red']['accent'];
	$dark   = array_column( PRESSYLO_DAILY_STYLES, 'dark', 'accent' )[ $accent ] ?? "color-mix(in srgb, {$accent} 45%, white)";
	return array(
		'logo_id'           => (int) get_theme_mod( 'custom_logo' ),
		'logo_dark_id'      => 0,
		'mark_id'           => 0,
		'accent_color'      => $accent,
		'accent_color_dark' => $dark,
	);
}

/**
 * Name, imprint and contact.
 *
 * @return array<string, mixed>
 */
function pressylo_daily_get_publication(): array {
	return pressylo_daily_has_plugin() ? pressylo_get_publication() : array(
		'name'                => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
		'tagline'             => wp_specialchars_decode( get_bloginfo( 'description' ), ENT_QUOTES ),
		'publisher'           => '',
		'editor'              => '',
		'address'             => '',
		'registration_number' => '',
		'phone'               => '',
		'email'               => '',
		'profiles'            => array(),
		'pages'               => array(),
	);
}

/**
 * Today and tomorrow for the line beside the name.
 *
 * @return array<string, array{date: string, label: string, second_label: string}>
 */
function pressylo_daily_get_date_line(): array {
	if ( pressylo_daily_has_plugin() ) {
		return pressylo_get_date_line();
	}
	$days = array();
	foreach ( array( 'today', 'tomorrow' ) as $day ) {
		$moment       = new DateTimeImmutable( $day, wp_timezone() );
		$days[ $day ] = array(
			'date'         => $moment->format( 'Y-m-d' ),
			'label'        => pressylo_daily_write_digits( (string) wp_date( (string) get_option( 'date_format' ), $moment->getTimestamp() ) ),
			'second_label' => '',
		);
	}
	return $days;
}

/**
 * The way to the present page.
 *
 * @return list<array{label: string, url: string}>
 */
function pressylo_daily_get_breadcrumbs(): array {
	if ( pressylo_daily_has_plugin() ) {
		return pressylo_get_breadcrumbs();
	}
	$steps   = array(
		array(
			'label' => __( 'Home', 'pressylo-daily' ),
			'url'   => home_url( '/' ),
		),
	);
	$section = is_singular( 'post' ) ? ( get_the_category()[0] ?? null ) : ( is_category() ? get_queried_object() : null );
	foreach ( $section instanceof WP_Term ? array( ...array_reverse( get_ancestors( $section->term_id, 'category' ) ), $section->term_id ) : array() as $id ) {
		$steps[] = array(
			'label' => (string) get_cat_name( $id ),
			'url'   => (string) get_category_link( $id ),
		);
	}
	return $steps;
}

/**
 * The largest sections with those below them.
 *
 * @param int $limit How many at the top.
 * @return list<array{id: int, name: string, url: string, below: list<array{id: int, name: string, url: string}>}>
 */
function pressylo_daily_get_sections( int $limit = 12 ): array {
	/**
	 * Asked once for a page.
	 *
	 * @var list<array{id: int, name: string, url: string, below: list<array{id: int, name: string, url: string}>}>|null $sections
	 */
	static $sections = null;
	if ( null === $sections ) {
		$terms    = get_terms(
			array(
				'taxonomy'     => 'category',
				'hide_empty'   => true,
				'pad_counts'   => true,
				'hierarchical' => true,
			)
		);
		$terms    = is_array( $terms ) ? array_filter( $terms, static fn( mixed $term ): bool => $term instanceof WP_Term ) : array();
		$sections = array();
		$describe = static fn( WP_Term $term ): array => array(
			'id'   => $term->term_id,
			'name' => $term->name,
			'url'  => (string) get_category_link( $term ),
		);
		usort( $terms, static fn( WP_Term $one, WP_Term $two ): int => $two->count <=> $one->count );
		foreach ( $terms as $term ) {
			// The section that WordPress brings along says nothing to readers.
			if ( 0 === $term->parent && 'uncategorized' !== $term->slug ) {
				$sections[] = $describe( $term ) + array(
					'below' => array_map( $describe, array_slice( array_values( wp_list_filter( $terms, array( 'parent' => $term->term_id ) ) ), 0, 8 ) ),
				);
			}
		}
	}
	return array_values( array_slice( $sections, 0, $limit ) );
}

/**
 * Answer of a function that only the plugin has.
 *
 * @param string $name      Its name without "pressylo_get_".
 * @param mixed  ...$values What it needs.
 * @return array<array-key, mixed> Empty without the plugin.
 */
function pressylo_daily_ask_plugin( string $name, mixed ...$values ): array {
	$function = "pressylo_get_{$name}";
	$answer   = function_exists( $function ) ? $function( ...$values ) : array();
	return is_array( $answer ) ? $answer : array();
}

/**
 * Parts of a section, for the line below its name.
 *
 * @param int $id The section.
 * @return list<array{name: string, url: string}>
 */
function pressylo_daily_get_parts_of_section( int $id ): array {
	$terms = get_terms(
		array(
			'taxonomy'   => 'category',
			'parent'     => $id,
			'hide_empty' => true,
			'number'     => 20,
		)
	);
	return is_array( $terms ) ? array_map(
		static fn( WP_Term $term ): array => array(
			'name' => $term->name,
			'url'  => (string) get_category_link( $term ),
		),
		array_values( array_filter( $terms, static fn( mixed $term ): bool => $term instanceof WP_Term ) )
	) : array();
}

/**
 * Years with articles, the newest first.
 *
 * @return list<int>
 */
function pressylo_daily_get_years(): array {
	$oldest = pressylo_daily_find_articles(
		array(
			'posts_per_page' => 1,
			'order'          => 'ASC',
		)
	);
	$now    = (int) wp_date( 'Y' );
	return range( $now, $oldest ? min( $now, (int) get_the_date( 'Y', $oldest[0] ) ) : $now );
}
