<?php
/**
 * Small parts that many templates print.
 *
 * @package Pressylo_Daily
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Drawings of the icons, made for this theme.
 */
const PRESSYLO_DAILY_ICONS = array(
	'search'   => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
	'menu'     => '<path d="M4 7h16M4 12h16M4 17h16"/>',
	'close'    => '<path d="M6 6l12 12M18 6L6 18"/>',
	'mode'     => '<path d="M20 14.5A8 8 0 0 1 9.5 4 8 8 0 1 0 20 14.5z"/>',
	'share'    => '<path d="M12 15V4M8 7.5l4-3.5 4 3.5M5 12v7h14v-7"/>',
	'feed'     => '<path d="M5 5a14 14 0 0 1 14 14M5 11a8 8 0 0 1 8 8"/><circle cx="6" cy="18" r="1"/>',
	'back'     => '<path d="M15 5l-7 7 7 7"/>',
	'next'     => '<path d="M9 5l7 7-7 7"/>',
	'play'     => '<path d="M8 5l11 7-11 7z"/>',
	'pictures' => '<rect x="3" y="6" width="14" height="12" rx="1"/><path d="M7 3h14v12"/>',
);

/**
 * Whether this is the newspaper front page and not page 2 or a fixed page.
 */
function pressylo_daily_is_front_page(): bool {
	return is_front_page() && is_home() && ! is_paged();
}

/**
 * Prints an icon. What it means stands beside it as text.
 *
 * @param string $name Its name.
 */
function pressylo_daily_show_icon( string $name ): void {
	echo '<svg class="pressylo-daily-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . PRESSYLO_DAILY_ICONS[ $name ] . '</svg>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Drawings of this file.
}

/**
 * Digits in the script of the website.
 *
 * @param string $text A number or date.
 */
function pressylo_daily_write_digits( string $text ): string {
	return str_starts_with( determine_locale(), 'bn' ) ? strtr( $text, array( '০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯' ) ) : $text;
}

/**
 * Prints a link to a feed, for readers who use a program for news.
 *
 * @param string $url Its address. Empty for none.
 */
function pressylo_daily_show_feed_link( string $url ): void {
	if ( '' !== $url ) {
		echo '<p class="pressylo-daily-feed-link"><a href="' . esc_url( $url ) . '" type="application/rss+xml">';
		pressylo_daily_show_icon( 'feed' );
		echo ' ' . esc_html__( 'RSS feed', 'pressylo-daily' ) . '</a></p>';
	}
}

/**
 * Prints a moment. A script changes it to "12 minutes ago" when it is new.
 *
 * @param string $moment In the form of ISO 8601.
 * @param string $kind   "relative", "clock" or "full".
 */
function pressylo_daily_show_time( string $moment, string $kind = 'relative' ): void {
	$time   = (int) strtotime( $moment );
	$date   = (string) get_option( 'date_format' );
	$clock  = (string) get_option( 'time_format' );
	$format = match ( $kind ) {
		'clock' => wp_date( 'Y-m-d' ) === wp_date( 'Y-m-d', $time ) ? $clock : 'j M',
		'full'  => "{$date}, {$clock}",
		default => $date,
	};
	printf(
		'<time datetime="%s"%s>%s</time>',
		esc_attr( $moment ),
		'relative' === $kind ? ' data-relative' : '',
		esc_html( pressylo_daily_write_digits( (string) wp_date( $format, $time ) ) )
	);
}

/**
 * Prints the place of an ad. The plugin decides whether there is one.
 *
 * @param string $slot Its key.
 */
function pressylo_daily_show_ad( string $slot ): void {
	/**
	 * The plugin Pressylo prints an ad here.
	 *
	 * @param string $slot Key of the place.
	 */
	do_action( 'pressylo_ad_slot', $slot );
}

/**
 * Prints a card.
 *
 * @param int                  $id      The article.
 * @param string               $kind    "lead", "standard", "compact", "headline", "list" or "opinion".
 * @param array<string, mixed> $options "has_intro", "has_section", "is_first" and "level".
 */
function pressylo_daily_show_card( int $id, string $kind = 'standard', array $options = array() ): void {
	$article = pressylo_daily_get_article( $id );
	if ( $article ) {
		$own                       = pressylo_daily_get_own_headline( $id );
		$article['front_headline'] = '' === $own ? $article['front_headline'] : esc_html( $own );
		$options['article']        = $article;
		$options['kind']           = $kind;
		get_template_part( 'template-parts/card/card', $kind, $options );
	}
}

/**
 * Prints a picture in its frame.
 *
 * @param int    $image_id The picture.
 * @param string $size     Largest size that is needed.
 * @param string $sizes    How wide it is on which screen.
 * @param bool   $is_first Whether it is the first large picture of the page.
 * @param bool   $has_alt  False when the headline beside it says everything.
 */
function pressylo_daily_show_picture( int $image_id, string $size, string $sizes, bool $is_first = false, bool $has_alt = false ): void {
	$attributes = array( 'sizes' => $sizes ) + ( $is_first ? array(
		'fetchpriority' => 'high',
		'loading'       => 'eager',
	) : array(
		'loading'       => 'lazy',
		'fetchpriority' => 'auto',
	) ) + ( $has_alt ? array() : array( 'alt' => '' ) );
	echo wp_get_attachment_image( $image_id, $size, false, $attributes ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Finished HTML of WordPress.
}

/**
 * Prints logo or name of the newspaper as link to the front page.
 *
 * @param bool $is_main Whether it stands at the top of the page.
 */
function pressylo_daily_show_brand( bool $is_main = false ): void {
	$brand  = pressylo_daily_get_brand();
	$name   = pressylo_daily_get_publication()['name'];
	$images = '';
	foreach ( array(
		'light' => $brand['logo_id'],
		'dark'  => $brand['logo_id'] ? $brand['logo_dark_id'] : 0,
	) as $mode => $image_id ) {
		if ( $image_id ) {
			$images .= wp_get_attachment_image(
				(int) $image_id,
				'medium_large',
				false,
				array(
					'class'         => "pressylo-daily-brand__{$mode}",
					'alt'           => $name,
					'loading'       => 'lazy',
					'fetchpriority' => 'auto',
					'sizes'         => '420px',
				)
			);
		}
	}
	// On phones the square one leaves more room for the news.
	$has_mark = $is_main && '' !== $images && $brand['mark_id'];
	if ( $has_mark ) {
		$images .= wp_get_attachment_image(
			(int) $brand['mark_id'],
			'thumbnail',
			false,
			array(
				'class'         => 'pressylo-daily-brand__mark',
				'alt'           => $name,
				'loading'       => 'lazy',
				'fetchpriority' => 'auto',
				'sizes'         => '40px',
			)
		);
	}
	printf(
		'<a class="pressylo-daily-brand%s" href="%s" rel="home"%s>%s</a>',
		$has_mark ? ' pressylo-daily-brand--has-mark' : '',
		esc_url( home_url( '/' ) ),
		$is_main && pressylo_daily_is_front_page() ? ' aria-current="page"' : '',
		'' === $images ? esc_html( $name ) : $images // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Finished HTML of WordPress.
	);
}

/**
 * Prints the head of a block with its link.
 *
 * @param string $label Name of the block.
 * @param string $url   Where more of it is. Empty for none.
 */
function pressylo_daily_show_block_head( string $label, string $url = '' ): void {
	echo '<div class="pressylo-daily-block__head">';
	if ( '' === $url ) {
		echo '<h2>' . esc_html( $label ) . '</h2>';
	} else {
		printf( '<h2><a href="%s">%s</a></h2>', esc_url( $url ), esc_html( $label ) );
		/* translators: %s: name of a section, only read aloud. */
		$more = sprintf( __( 'All<span class="screen-reader-text"> of %s</span>', 'pressylo-daily' ), esc_html( $label ) );
		printf( '<a class="pressylo-daily-block__more" href="%s">%s <span aria-hidden="true">→</span></a>', esc_url( $url ), wp_kses( $more, array( 'span' => array( 'class' => true ) ) ) );
	}
	echo '</div>';
}

/**
 * Prints the most read articles, or the newest.
 */
function pressylo_daily_show_most_read(): void {
	$list = pressylo_daily_get_most_read();
	pressylo_daily_prime( $list['articles'] );
	if ( ! $list['articles'] ) {
		return;
	}
	pressylo_daily_show_block_head( $list['label'] );
	if ( ! $list['is_counted'] ) {
		pressylo_daily_show_times( $list['articles'] );
		return;
	}
	echo '<ol class="pressylo-daily-numbered">';
	foreach ( array_filter( array_map( 'pressylo_daily_get_article', $list['articles'] ) ) as $article ) {
		printf( '<li><a href="%s">%s</a></li>', esc_url( $article['url'] ), wp_kses_post( $article['front_headline'] ) );
	}
	echo '</ol>';
}

/**
 * Prints headlines with their times.
 *
 * @param list<int> $ids Articles.
 */
function pressylo_daily_show_times( array $ids ): void {
	echo '<ul class="pressylo-daily-plain-list pressylo-daily-times">';
	foreach ( array_filter( array_map( 'pressylo_daily_get_article', $ids ) ) as $article ) {
		echo '<li>';
		pressylo_daily_show_time( $article['published_at'], 'clock' );
		printf( '<a href="%s">%s</a></li>', esc_url( $article['url'] ), wp_kses_post( $article['front_headline'] ) );
	}
	echo '</ul>';
}

/**
 * Puts the zones of the front page into blocks. Sections that stand side by
 * side become one block, and a single one gets a form that fills the page.
 *
 * @param array<string, array<string, mixed>> $zones Zones in their order.
 * @return list<array<string, mixed>> What each block needs, with "part" as name of its file.
 */
function pressylo_daily_group_zones( array $zones ): array {
	$blocks  = array();
	$columns = array();
	$close   = static fn( array $columns ): array => array_map(
		static fn( array $row ): array => 1 === count( $row ) ? array( 'part' => 'look-lead-and-grid' ) + $row[0] : array(
			'part'    => 'look-three-columns',
			'columns' => $row,
		),
		array_chunk( $columns, 3 )
	);
	foreach ( $zones as $key => $zone ) {
		if ( 'three_columns' === ( $zone['look'] ?? '' ) && $zone['articles'] ) {
			$columns[] = $zone;
			continue;
		}
		$blocks  = array( ...$blocks, ...$close( $columns ) );
		$columns = array();
		if ( 'most_read' === $key || ( 'reader_service' === $key && ! isset( $zones['most_read'] ) ) ) {
			$blocks[] = array(
				'part'         => 'most-read',
				'has_list'     => 'most_read' === $key,
				'has_services' => isset( $zones['reader_service'] ),
			);
		} elseif ( ! empty( $zone['articles'] ) ) {
			$own_parts = array(
				'live_now'         => 'live-now',
				'special_coverage' => 'special-coverage',
			);
			$blocks[]  = array( 'part' => $own_parts[ $key ] ?? 'look-' . str_replace( '_', '-', $zone['look'] ) ) + $zone;
		}
	}
	return array( ...$blocks, ...$close( $columns ) );
}

/**
 * Prints the way to the present page.
 */
function pressylo_daily_show_breadcrumbs(): void {
	$steps = pressylo_daily_get_breadcrumbs();
	if ( count( $steps ) < 2 ) {
		return;
	}
	echo '<nav class="pressylo-daily-crumbs" aria-label="' . esc_attr__( 'You are here', 'pressylo-daily' ) . '"><ol>';
	foreach ( $steps as $step ) {
		echo '<li>' . ( '' === $step['url'] ? esc_html( $step['label'] ) : sprintf( '<a href="%s">%s</a>', esc_url( $step['url'] ), esc_html( $step['label'] ) ) ) . '</li>';
	}
	echo '</ol></nav>';
}

/**
 * Prints the names of the authors with links.
 *
 * @param list<array<string, mixed>> $byline From the contract.
 */
function pressylo_daily_show_names( array $byline ): void {
	$names = array_map( static fn( array $author ): string => '' === $author['url'] ? esc_html( $author['name'] ) : sprintf( '<a href="%s" rel="author">%s</a>', esc_url( $author['url'] ), esc_html( $author['name'] ) ), $byline );
	echo wp_kses_post( wp_sprintf_l( '%l', $names ) );
}

/**
 * Prints what a picture shows and who made it.
 *
 * @param int $image_id The picture.
 */
function pressylo_daily_show_caption( int $image_id ): void {
	$about  = pressylo_daily_ask_plugin( 'image_credit', $image_id );
	$text   = (string) ( $about['caption'] ?? wp_get_attachment_caption( $image_id ) );
	$credit = implode( ' / ', array_filter( array( $about['credit'] ?? '', $about['source'] ?? '' ) ) );
	if ( '' === $text && '' === $credit ) {
		return;
	}
	echo '<figcaption>' . wp_kses_post( $text );
	if ( '' !== $credit ) {
		/* translators: %s: name of a photographer or agency. */
		echo ' <span>' . esc_html( sprintf( __( 'Picture: %s', 'pressylo-daily' ), $credit ) ) . '</span>';
	}
	echo '</figcaption>';
}

/**
 * Prints what the main video or recording shows and who made it.
 *
 * @param array<string, mixed> $media From the contract.
 */
function pressylo_daily_show_player_caption( array $media ): void {
	$text   = (string) ( $media['caption'] ?? '' );
	$credit = (string) ( $media['credit'] ?? '' );
	if ( '' === $text && '' === $credit ) {
		return;
	}
	echo '<figcaption>' . wp_kses_post( $text );
	if ( '' !== $credit ) {
		/* translators: %s: name of a person, channel or agency. */
		$words = 'audio' === $media['kind'] ? __( 'Recording: %s', 'pressylo-daily' ) : __( 'Video: %s', 'pressylo-daily' );
		echo ' <span>' . esc_html( sprintf( $words, $credit ) ) . '</span>';
	}
	echo '</figcaption>';
}

/**
 * Name of the year, month or day of this page.
 */
function pressylo_daily_name_period(): string {
	$moment = pressylo_daily_get_period_start();
	return pressylo_daily_write_digits( (string) wp_date( is_day() ? (string) get_option( 'date_format' ) : ( is_month() ? 'F Y' : 'Y' ), $moment->getTimestamp() ) );
}

/**
 * First moment of the year, month or day of this page.
 */
function pressylo_daily_get_period_start(): DateTimeImmutable {
	$year = (int) get_query_var( 'year' );
	return ( new DateTimeImmutable( 'today', wp_timezone() ) )->setDate(
		$year ? $year : (int) wp_date( 'Y' ),
		max( 1, (int) get_query_var( 'monthnum' ) ),
		max( 1, (int) get_query_var( 'day' ) )
	);
}

/**
 * Links to the time before, the time above and the time after.
 *
 * @return list<array{name: string, url: string}>
 */
function pressylo_daily_get_near_periods(): array {
	$start = pressylo_daily_get_period_start();
	$unit  = is_day() ? 'day' : ( is_month() ? 'month' : 'year' );
	$form  = array(
		'day'   => 'j F',
		'month' => 'F Y',
		'year'  => 'Y',
	);
	$link  = static function ( DateTimeImmutable $moment, string $unit ) use ( $form ): array {
		$parts = array_map( 'intval', explode( '-', $moment->format( 'Y-n-j' ) ) );
		return array(
			'name' => pressylo_daily_write_digits( (string) wp_date( $form[ $unit ], $moment->getTimestamp() ) ),
			'url'  => match ( $unit ) {
				'day'   => get_day_link( ...$parts ),
				'month' => get_month_link( $parts[0], $parts[1] ),
				default => get_year_link( $parts[0] ),
			},
		);
	};
	$links = array( $link( $start->modify( "-1 {$unit}" ), $unit ) );
	if ( 'day' === $unit ) {
		$links[] = $link( $start, 'month' );
	} elseif ( 'month' === $unit ) {
		$links[] = $link( $start, 'year' );
	}
	$after = $start->modify( "+1 {$unit}" );
	if ( $after->getTimestamp() <= time() ) {
		$links[] = $link( $after, $unit );
	}
	return $links;
}

/**
 * Days of the shown month with articles, kept for some minutes.
 *
 * @return array{month: string, days: array<int, string>} Address by day. No month on the page of a year.
 */
function pressylo_daily_get_article_days(): array {
	if ( is_year() ) {
		return array(
			'month' => '',
			'days'  => array(),
		);
	}
	global $wpdb;
	$start = pressylo_daily_get_period_start()->modify( 'first day of this month' );
	$month = $start->format( 'Y-m' );
	$key   = "days_{$month}_" . wp_cache_get_last_changed( 'posts' );
	$found = wp_cache_get( $key, 'pressylo-daily' );
	if ( ! is_array( $found ) ) {
		$found = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- WordPress has no question for days with articles. The answer is kept.
			$wpdb->prepare(
				"SELECT DISTINCT DAYOFMONTH( post_date ) FROM {$wpdb->posts} WHERE post_type = 'post' AND post_status = 'publish' AND post_date >= %s AND post_date < %s",
				$start->format( 'Y-m-d 00:00:00' ),
				$start->modify( '+1 month' )->format( 'Y-m-d 00:00:00' )
			)
		);
		wp_cache_set( $key, $found, 'pressylo-daily', 5 * MINUTE_IN_SECONDS );
	}
	$days = array();
	foreach ( array_map( 'intval', $found ) as $day ) {
		$days[ $day ] = get_day_link( (int) $start->format( 'Y' ), (int) $start->format( 'n' ), $day );
	}
	return compact( 'month', 'days' );
}

/**
 * Prints a month as a calendar. Days with something to read are links.
 *
 * @param string             $month E.g. "2026-12". Nothing is printed when it is empty.
 * @param array<int, string> $days  Address by day.
 */
function pressylo_daily_show_calendar( string $month, array $days ): void {
	global $wp_locale;
	if ( '' === $month ) {
		return;
	}
	$start = new DateTimeImmutable( "{$month}-01", wp_timezone() );
	$first = (int) get_option( 'start_of_week', 0 );
	$empty = ( (int) $start->format( 'w' ) - $first + 7 ) % 7;
	$count = (int) $start->format( 't' );
	$shown = is_day() ? (int) get_query_var( 'day' ) : 0;
	echo '<table class="pressylo-daily-calendar"><caption>' . esc_html( pressylo_daily_write_digits( (string) wp_date( 'F Y', $start->getTimestamp() ) ) ) . '</caption><thead><tr>';
	for ( $place = 0; $place < 7; $place++ ) {
		$name = $wp_locale->get_weekday( ( $first + $place ) % 7 );
		printf( '<th scope="col"><abbr title="%s">%s</abbr></th>', esc_attr( $name ), esc_html( $wp_locale->get_weekday_abbrev( $name ) ) );
	}
	echo '</tr></thead><tbody><tr>' . str_repeat( '<td></td>', $empty ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Empty cells.
	for ( $day = 1; $day <= $count; $day++ ) {
		$name = pressylo_daily_write_digits( (string) $day );
		if ( 1 < $day && 0 === ( $empty + $day - 1 ) % 7 ) {
			echo '</tr><tr>';
		}
		if ( isset( $days[ $day ] ) ) {
			printf( '<td><a href="%s"%s>%s</a></td>', esc_url( $days[ $day ] ), $day === $shown ? ' aria-current="date"' : '', esc_html( $name ) );
		} else {
			echo '<td>' . esc_html( $name ) . '</td>';
		}
	}
	echo str_repeat( '<td></td>', ( 7 - ( $empty + $count ) % 7 ) % 7 ) . '</tr></tbody></table>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Empty cells.
}

/**
 * Prints links to the pages around this one, for lists that are not articles.
 *
 * @param bool $has_more Whether there is an older page.
 */
function pressylo_daily_show_page_links( bool $has_more ): void {
	$number = max( 1, (int) get_query_var( 'paged' ) );
	if ( 1 === $number && ! $has_more ) {
		return;
	}
	echo '<nav class="navigation pagination" aria-label="' . esc_attr__( 'Pages', 'pressylo-daily' ) . '"><div class="nav-links">';
	if ( $number > 1 ) {
		printf( '<a class="prev page-numbers" href="%s">%s</a>', esc_url( get_pagenum_link( $number - 1 ) ), esc_html__( 'Newer', 'pressylo-daily' ) );
	}
	if ( $has_more ) {
		printf( '<a class="next page-numbers" href="%s">%s</a>', esc_url( get_pagenum_link( $number + 1 ) ), esc_html__( 'Older', 'pressylo-daily' ) );
	}
	echo '</div></nav>';
}

/**
 * Says in which language an article is, when it is not that of the website. Browsers and screen readers need it.
 *
 * @param string $code E.g. "en". Empty for the usual language.
 */
function pressylo_daily_show_language( string $code ): void {
	if ( '' !== $code ) {
		$is_right_to_left = in_array( strtok( $code, '-' ), array( 'ar', 'dv', 'fa', 'he', 'ps', 'sd', 'ug', 'ur', 'yi' ), true );
		echo ' lang="' . esc_attr( $code ) . '" dir="' . ( $is_right_to_left ? 'rtl' : 'ltr' ) . '"';
	}
}
