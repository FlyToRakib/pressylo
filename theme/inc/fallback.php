<?php
/**
 * What the theme shows without the plugin Pressylo, from WordPress alone.
 *
 * @package Pressylo_Daily
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Asks WordPress for ids of articles. The answer is kept for some minutes and
 * each article is checked again before it is shown.
 *
 * @param array<string, mixed> $query What is wanted, in the words of WP_Query.
 * @return list<int>
 */
function pressylo_daily_find_articles( array $query ): array {
	$query += array(
		'post_type'              => 'post',
		'post_status'            => 'publish',
		'has_password'           => false,
		'ignore_sticky_posts'    => true,
		'no_found_rows'          => true,
		'fields'                 => 'ids',
		'update_post_meta_cache' => false,
		'update_post_term_cache' => false,
	);
	$key    = 'articles_' . md5( (string) wp_json_encode( $query ) . wp_cache_get_last_changed( 'posts' ) );
	$ids    = wp_cache_get( $key, 'pressylo-daily' );
	if ( ! is_array( $ids ) ) {
		$ids = ( new WP_Query( $query ) )->posts;
		wp_cache_set( $key, $ids, 'pressylo-daily', 5 * MINUTE_IN_SECONDS );
	}
	$ids = array_map( 'intval', (array) $ids );
	_prime_post_caches( $ids );
	return array_values( array_filter( $ids, static fn( int $id ): bool => 'publish' === get_post_status( $id ) ) );
}

/**
 * Lets the search ask for days. The plugin knows them itself.
 *
 * @param string[] $names Names that WordPress reads from an address.
 * @return string[]
 */
function pressylo_daily_add_search_days( array $names ): array {
	return array_values( array_unique( array( ...$names, 'from_day', 'until_day' ) ) );
}
add_filter( 'query_vars', 'pressylo_daily_add_search_days' );

/**
 * Keeps a search between two days when the plugin is not there.
 *
 * @param WP_Query $query What WordPress looks for.
 */
function pressylo_daily_limit_search( WP_Query $query ): void {
	if ( is_admin() || ! $query->is_main_query() || ! $query->is_search() || pressylo_daily_has_plugin() ) {
		return;
	}
	$period = array_filter(
		array(
			'after'  => pressylo_daily_read_search_day( 'from_day' ),
			'before' => pressylo_daily_read_search_day( 'until_day' ),
		)
	);
	if ( $period ) {
		$query->set( 'date_query', array( $period + array( 'inclusive' => true ) ) );
	}
}
add_action( 'pre_get_posts', 'pressylo_daily_limit_search' );

/**
 * One article in the same form as from the plugin.
 *
 * @param int $id The article.
 * @return array<string, mixed>
 */
function pressylo_daily_make_article( int $id ): array {
	$post = get_post( $id );
	if ( ! $post instanceof WP_Post ) {
		return array();
	}
	$section = get_the_category( $id )[0] ?? null;
	$format  = (string) get_post_format( $post );
	$written = (int) get_post_time( 'U', true, $post );
	$changed = (int) get_post_modified_time( 'U', true, $post );
	$words   = count( (array) preg_split( '/\s+/u', wp_strip_all_tags( $post->post_content ), -1, PREG_SPLIT_NO_EMPTY ) );
	return array(
		'id'              => $id,
		'url'             => (string) get_permalink( $post ),
		'headline'        => get_the_title( $post ),
		'front_headline'  => get_the_title( $post ),
		'kicker'          => '',
		'standfirst'      => post_password_required( $post ) ? '' : trim( $post->post_excerpt ),
		'format'          => '' === $format ? 'standard' : $format,
		'label'           => '' === $format ? '' : get_post_format_string( $format ),
		'is_sponsored'    => false,
		'is_retracted'    => false,
		'section'         => array(
			'id'   => $section->term_id ?? 0,
			'name' => $section->name ?? '',
			'url'  => $section ? (string) get_category_link( $section ) : '',
		),
		'published_at'    => (string) get_post_time( DATE_ATOM, true, $post ),
		'updated_at'      => gmdate( DATE_ATOM, $changed > $written + HOUR_IN_SECONDS ? $changed : $written ),
		'image_id'        => (int) get_post_thumbnail_id( $post ),
		'reading_minutes' => max( 1, (int) round( $words / 200 ) ),
		'word_count'      => $words,
		'dateline'        => '',
		'place'           => '',
		'source'          => '',
		'format_fields'   => array(),
		'verdict'         => '',
		'has_paid_links'  => false,
		'is_ai_labelled'  => false,
		'language'        => '',
	);
}

/**
 * Front page from the newest articles: kept on top first, then the newest,
 * then the largest sections. No article appears twice.
 *
 * @return array{layout: string, zones: array<string, array<string, mixed>>}
 */
function pressylo_daily_make_front_page(): array {
	$kept     = array_map( 'intval', (array) get_option( 'sticky_posts', array() ) );
	$newest   = pressylo_daily_find_articles( array( 'posts_per_page' => 40 ) );
	$kept     = $kept ? pressylo_daily_find_articles(
		array(
			'post__in'       => $kept,
			'posts_per_page' => 6,
		)
	) : array();
	$top      = array_values( array_unique( array( ...$kept, ...$newest ) ) );
	$used     = array();
	$sections = pressylo_daily_get_sections( 10 );
	$zones    = array();
	$take     = static function ( array $ids, int $most, int $least = 0 ) use ( &$used ): array {
		$free = array_slice( array_values( array_diff( $ids, $used ) ), 0, $most );
		if ( count( $free ) < $least ) {
			return array();
		}
		$used = array( ...$used, ...$free );
		return $free;
	};
	$special  = array(
		'video'   => 'post-format-video',
		'audio'   => 'post-format-audio',
		'gallery' => 'post-format-gallery',
	);
	foreach ( pressylo_daily_get_front_zones() as $zone ) {
		$key  = $zone['key'];
		$name = $zone['label'];
		$url  = '';
		if ( in_array( $key, array( 'lead_story', 'top_stories', 'latest' ), true ) ) {
			$ids = $take( 'latest' === $key ? $newest : $top, $zone['count'] );
		} elseif ( isset( $special[ $key ] ) ) {
			$url = get_post_format_link( $key );
			$url = is_string( $url ) ? $url : '';
			$ids = $take(
				pressylo_daily_find_articles(
					array(
						'posts_per_page' => $zone['count'] * 2,
						'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- The answer is kept.
							array(
								'taxonomy' => 'post_format',
								'field'    => 'slug',
								'terms'    => $special[ $key ],
							),
						),
					)
				),
				$zone['count']
			);
		} elseif ( str_starts_with( $key, 'section_row_' ) ) {
			do {
				$section = array_shift( $sections );
				$ids     = $section ? $take(
					pressylo_daily_find_articles(
						array(
							'posts_per_page' => $zone['count'] * 4,
							'cat'            => $section['id'],
						)
					),
					$zone['count'],
					$zone['min']
				) : array();
			} while ( $section && ! $ids );
			$name = $section['name'] ?? '';
			$url  = $section['url'] ?? '';
		} else {
			$ids = array();
		}
		if ( $ids || 'most_read' === $key ) {
			$zones[ $key ] = array(
				'label'    => $name,
				'url'      => $url,
				'look'     => $zone['look'],
				'articles' => $ids,
			);
		}
	}
	return array(
		'layout' => (string) pressylo_daily_get_setting( 'front_page_layout' ),
		'zones'  => $zones,
	);
}
