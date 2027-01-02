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
	'sun'      => '<circle cx="12" cy="12" r="4"/><path d="M12 3v2M12 19v2M3 12h2M19 12h2M5.6 5.6 7 7M17 17l1.4 1.4M18.4 5.6 17 7M7 17l-1.4 1.4"/>',
	'moon'     => '<path d="M20 14.5A8 8 0 0 1 9.5 4 8 8 0 1 0 20 14.5z"/>',
	'share'    => '<path d="M12 15V4M8 7.5l4-3.5 4 3.5M5 12v7h14v-7"/>',
	'feed'     => '<path d="M5 5a14 14 0 0 1 14 14M5 11a8 8 0 0 1 8 8"/><circle cx="6" cy="18" r="1"/>',
	'back'     => '<path d="M15 5l-7 7 7 7"/>',
	'next'     => '<path d="M9 5l7 7-7 7"/>',
	'play'     => '<path d="M8 5l11 7-11 7z"/>',
	'pause'    => '<path d="M8 5v14M16 5v14"/>',
	'pictures' => '<rect x="3" y="6" width="14" height="12" rx="1"/><path d="M7 3h14v12"/>',
	'print'    => '<path d="M7 9V4h10v5M7 17H4V9h16v8h-3M7 14h10v6H7z"/>',
	'check'    => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
	'link'     => '<path d="M10 14a4 4 0 0 0 5.7 0l3-3A4 4 0 0 0 13 5.3l-1.2 1.2M14 10a4 4 0 0 0-5.7 0l-3 3A4 4 0 0 0 11 18.7l1.2-1.2"/>',
);

/**
 * Signs of the services where articles are shared, from Simple Icons (CC0).
 */
const PRESSYLO_DAILY_NETWORK_ICONS = array(
	'facebook' => 'M9.101 23.691v-7.98H6.627v-3.667h2.474v-1.58c0-4.085 1.848-5.978 5.858-5.978.401 0 .955.042 1.468.103a8.68 8.68 0 0 1 1.141.195v3.325a8.623 8.623 0 0 0-.653-.036 26.805 26.805 0 0 0-.733-.009c-.707 0-1.259.096-1.675.309a1.686 1.686 0 0 0-.679.622c-.258.42-.374.995-.374 1.752v1.297h3.919l-.386 2.103-.287 1.564h-3.246v8.245C19.396 23.238 24 18.179 24 12.044c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.628 3.874 10.35 9.101 11.647Z',
	'x'        => 'M18.901 1.153h3.68l-8.04 9.19L24 22.846h-7.406l-5.8-7.584-6.638 7.584H.474l8.6-9.83L0 1.154h7.594l5.243 6.932ZM17.61 20.644h2.039L6.486 3.24H4.298Z',
	'whatsapp' => 'M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413Z',
	'telegram' => 'M11.944 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0a12 12 0 0 0-.056 0zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 0 1 .171.325c.016.093.036.306.02.472-.18 1.898-.962 6.502-1.36 8.627-.168.9-.499 1.201-.82 1.23-.696.065-1.225-.46-1.9-.902-1.056-.693-1.653-1.124-2.678-1.8-1.185-.78-.417-1.21.258-1.91.177-.184 3.247-2.977 3.307-3.23.007-.032.014-.15-.056-.212s-.174-.041-.249-.024c-.106.024-1.793 1.14-5.061 3.345-.48.33-.913.49-1.302.48-.428-.008-1.252-.241-1.865-.44-.752-.245-1.349-.374-1.297-.789.027-.216.325-.437.893-.663 3.498-1.524 5.83-2.529 6.998-3.014 3.332-1.386 4.025-1.627 4.476-1.635z',
	'linkedin' => 'M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433c-1.144 0-2.063-.926-2.063-2.065 0-1.138.92-2.063 2.063-2.063 1.14 0 2.064.925 2.064 2.063 0 1.139-.925 2.065-2.064 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z',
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
	echo '<svg class="pressylo-daily-icon pressylo-daily-icon--' . esc_attr( $name ) . '" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . PRESSYLO_DAILY_ICONS[ $name ] . '</svg>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Drawings of this file.
}

/**
 * Prints the sign of a service in the color of the text. Services that somebody has added get a link sign.
 *
 * @param string $network Its key.
 */
function pressylo_daily_show_network_icon( string $network ): void {
	if ( isset( PRESSYLO_DAILY_NETWORK_ICONS[ $network ] ) ) {
		echo '<svg class="pressylo-daily-icon pressylo-daily-icon--network" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="' . esc_attr( PRESSYLO_DAILY_NETWORK_ICONS[ $network ] ) . '"/></svg>';
	} else {
		pressylo_daily_show_icon( 'link' );
	}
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
	// One or two picture stories would leave most of their row empty, so they stand at the end of the videos.
	if ( ! empty( $zones['video']['articles'] ) && count( $zones['gallery']['articles'] ?? array() ) < 3 ) {
		$zones['video']['articles'] = array( ...$zones['video']['articles'], ...( $zones['gallery']['articles'] ?? array() ) );
		unset( $zones['gallery'] );
	}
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
