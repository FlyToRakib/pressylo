<?php
/**
 * What the plugin Pressylo must know: layouts, zones and settings.
 *
 * @package Pressylo_Daily
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tells the plugin. On "init", because names are translated.
 */
function pressylo_daily_declare_support(): void {
	/**
	 * Lets a child theme add layouts, zones, settings and formats.
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, mixed> $support What this theme can show.
	 */
	$support = apply_filters(
		'pressylo_daily_support',
		array(
			'api'                => 1,
			'front_page_layouts' => array(
				'modern'     => array(
					'label' => __( 'Modern', 'pressylo-daily' ),
					'zones' => pressylo_daily_get_front_zones(),
				),
				'broadsheet' => array(
					'label' => __( 'Like a printed newspaper', 'pressylo-daily' ),
					'zones' => pressylo_daily_get_front_zones( array( 'top_stories' => 6 ) ),
				),
				'magazine'   => array(
					'label' => __( 'Magazine with large pictures', 'pressylo-daily' ),
					'zones' => pressylo_daily_get_front_zones(
						array(
							'top_stories' => 3,
							'latest'      => 6,
						),
						array( 'lead_and_grid', 'card_row' )
					),
				),
				'local'      => array(
					'label' => __( 'Local news', 'pressylo-daily' ),
					'zones' => pressylo_daily_get_front_zones(
						array(
							'top_stories' => 4,
							'latest'      => 10,
						),
						array( 'three_columns' )
					),
				),
			),
			'section_layouts'    => array(
				'section_standard' => array(
					'label' => __( 'One large story with four beside it', 'pressylo-daily' ),
					'zones' => pressylo_daily_get_section_zones( 4 ),
				),
				'section_large'    => array(
					'label' => __( 'One story over the full width', 'pressylo-daily' ),
					'zones' => pressylo_daily_get_section_zones( 3 ),
				),
			),
			'article_formats'    => array( 'standard', 'breaking', 'live_blog', 'video', 'audio', 'gallery', 'opinion', 'editorial', 'analysis', 'interview', 'review', 'explainer', 'fact_check', 'press_release', 'sponsored' ),
			'ad_slots'           => pressylo_daily_get_ad_slots(),
			'appearance_fields'  => pressylo_daily_get_appearance_fields(),
		)
	);
	add_theme_support( 'pressylo', $support );
}
add_action( 'init', 'pressylo_daily_declare_support', 5 );

/**
 * Places for ads, each with the sizes for phone, tablet and computer. The
 * first group is used at first, the last size is the largest one possible.
 *
 * @return array<string, array<string, mixed>>
 */
function pressylo_daily_get_ad_slots(): array {
	$slot = static fn( string $label, array $phone, array $tablet, array $desktop, array $largest, bool $is_active = true ): array => array(
		'label'     => $label,
		'sizes'     => array(
			'phone'   => $phone,
			'tablet'  => $tablet,
			'desktop' => $desktop,
		),
		'largest'   => array_combine( array( 'phone', 'tablet', 'desktop' ), $largest ),
		'is_active' => $is_active,
	);
	$wide = array( '970x250', '970x90', '728x90' );
	return array(
		'header_top'     => $slot( __( 'Above the name of the newspaper', 'pressylo-daily' ), array( '320x100', '320x50' ), array( '728x90' ), array( '970x90', '728x90' ), array( '336x100', '728x90', '1280x250' ) ),
		// Both at the top would be too much, so the ad team switches this one on when it is wanted.
		'below_header'   => $slot( __( 'Below the menu', 'pressylo-daily' ), array( '320x100' ), array( '728x90' ), array( '970x250', '970x90' ), array( '336x100', '728x90', '1280x250' ), false ),
		'sponsor_line'   => $slot( __( 'Sponsor beside the name of a section', 'pressylo-daily' ), array( '160x60' ), array( '160x60' ), array( '160x60' ), array( '160x60', '160x60', '160x60' ) ),
		/* translators: %d: number of a place on the front page. */
		'front_1'        => $slot( sprintf( __( 'Front page, place %d', 'pressylo-daily' ), 1 ), array( '300x250' ), array( '728x90' ), $wide, array( '336x480', '728x250', '1280x360' ) ),
		/* translators: %d: number of a place on the front page. */
		'front_2'        => $slot( sprintf( __( 'Front page, place %d', 'pressylo-daily' ), 2 ), array( '300x250' ), array( '728x90' ), $wide, array( '336x480', '728x250', '1280x360' ) ),
		/* translators: %d: number of a place on the front page. */
		'front_3'        => $slot( sprintf( __( 'Front page, place %d', 'pressylo-daily' ), 3 ), array( '300x250' ), array( '728x90' ), $wide, array( '336x480', '728x250', '1280x360' ) ),
		'front_side'     => $slot( __( 'Front page, beside the newest articles', 'pressylo-daily' ), array(), array(), array( '300x250', '300x600' ), array( '', '', '300x600' ) ),
		'section_top'    => $slot( __( 'Lists, below the heading', 'pressylo-daily' ), array( '320x100' ), array( '728x90' ), array( '970x90', '728x90' ), array( '336x280', '728x250', '1280x250' ) ),
		'list_inline'    => $slot( __( 'Lists, between articles', 'pressylo-daily' ), array( '300x250' ), array( '728x90' ), array( '728x90' ), array( '336x480', '728x250', '970x250' ) ),
		'article_top'    => $slot( __( 'Article, above the text', 'pressylo-daily' ), array( '320x100' ), array( '728x90', '468x60' ), array( '728x90' ), array( '336x280', '728x90', '728x90' ) ),
		'article_inline' => $slot( __( 'Article, between paragraphs', 'pressylo-daily' ), array( '300x250' ), array( '300x250', '336x280' ), array( '300x250', '336x280' ), array( '336x480', '640x480', '640x480' ) ),
		'article_end'    => $slot( __( 'Article, after the text', 'pressylo-daily' ), array( '300x250' ), array( '728x90', '468x60' ), array( '728x90' ), array( '336x480', '728x280', '728x280' ) ),
		'article_side'   => $slot( __( 'Article, beside the text', 'pressylo-daily' ), array(), array(), array( '300x600', '160x600', '300x250' ), array( '', '', '300x600' ) ),
		'phone_sticky'   => $slot( __( 'Phone, at the lower edge. Only own ads', 'pressylo-daily' ), array( '320x50' ), array(), array(), array( '336x100', '', '' ) ),
	);
}

/**
 * Zones of a section page. The list of all articles follows below.
 *
 * @param int $count Stories beside the large one.
 * @return list<array<string, mixed>>
 */
function pressylo_daily_get_section_zones( int $count ): array {
	return array(
		array(
			'key'         => 'lead_story',
			'label'       => __( 'Lead story', 'pressylo-daily' ),
			'min'         => 0,
			'max'         => 1,
			'count'       => 1,
			'fill_modes'  => array( 'mixed', 'newest' ),
			'is_movable'  => false,
			'is_hideable' => false,
		),
		array(
			'key'         => 'top_stories',
			'label'       => __( 'Top stories', 'pressylo-daily' ),
			'min'         => 0,
			'max'         => $count,
			'count'       => $count,
			'fill_modes'  => array( 'mixed', 'newest' ),
			'is_movable'  => false,
			'is_hideable' => false,
		),
	);
}

/**
 * Zones of the front page from top to bottom.
 *
 * @param array<string, int> $counts    Articles in a zone, when it is not the usual number.
 * @param list<string>       $row_looks Looks of the sections in turn. Empty for the usual ones.
 * @return list<array<string, mixed>>
 */
function pressylo_daily_get_front_zones( array $counts = array(), array $row_looks = array() ): array {
	$looks = array( 'lead_and_grid', 'lead_and_list', 'card_row', 'headline_list', 'three_columns', 'swipe_row' );
	$zone  = static fn( string $key, string $label, int $count, array $modes, array $looks = array(), int $min = 0 ): array => array(
		'key'         => $key,
		'label'       => $label,
		'min'         => $min,
		'max'         => 'lead_story' === $key ? 1 : max( $count, 12 ),
		'count'       => $counts[ $key ] ?? $count,
		'fill_modes'  => $modes,
		'looks'       => $looks,
		'look'        => $looks[0] ?? '',
		// The top of the page is one block.
		'is_movable'  => ! in_array( $key, array( 'topics_line', 'lead_story', 'top_stories', 'latest' ), true ),
		'is_hideable' => 'lead_story' !== $key,
	);
	$row   = static fn( int $number, int $count, string $look ): array => $zone(
		"section_row_{$number}",
		/* translators: %d: number of a block on the front page. */
		sprintf( __( 'Section %d', 'pressylo-daily' ), $number ),
		$count,
		array( 'newest', 'mixed' ),
		array_values( array_unique( array( $row_looks ? $row_looks[ ( $number - 1 ) % count( $row_looks ) ] : $look, ...$looks ) ) ),
		3
	);
	return array(
		$zone( 'topics_line', __( 'Topics today', 'pressylo-daily' ), 8, array( 'by_itself' ) ),
		$zone( 'lead_story', __( 'Lead story', 'pressylo-daily' ), 1, array( 'mixed', 'newest' ) ),
		$zone( 'top_stories', __( 'Top stories', 'pressylo-daily' ), 5, array( 'mixed', 'manual', 'newest' ) ),
		$zone( 'latest', __( 'Latest', 'pressylo-daily' ), 8, array( 'newest' ) ),
		$zone( 'live_now', __( 'Live', 'pressylo-daily' ), 2, array( 'live' ) ),
		$zone( 'special_coverage', __( 'Special coverage', 'pressylo-daily' ), 4, array( 'coverage' ) ),
		$row( 1, 5, 'lead_and_grid' ),
		$row( 2, 4, 'three_columns' ),
		$row( 3, 4, 'three_columns' ),
		$row( 4, 4, 'three_columns' ),
		$zone( 'video', __( 'Video', 'pressylo-daily' ), 6, array( 'newest', 'mixed' ), array( 'swipe_row', 'card_row' ) ),
		$zone( 'opinion', __( 'Opinion', 'pressylo-daily' ), 4, array( 'newest', 'mixed' ), array( 'portraits', 'headline_list' ) ),
		$zone( 'in_depth', __( 'In depth', 'pressylo-daily' ), 1, array( 'newest', 'mixed' ), array( 'wide_feature', 'card_row' ) ),
		$row( 5, 4, 'three_columns' ),
		$row( 6, 4, 'three_columns' ),
		$row( 7, 4, 'three_columns' ),
		$zone( 'gallery', __( 'Pictures', 'pressylo-daily' ), 4, array( 'newest', 'mixed' ), array( 'card_row', 'swipe_row' ) ),
		$row( 8, 4, 'card_row' ),
		$row( 9, 4, 'card_row' ),
		$row( 10, 4, 'card_row' ),
		$zone( 'audio', __( 'Listen', 'pressylo-daily' ), 3, array( 'newest', 'mixed' ), array( 'headline_list', 'card_row' ) ),
		$zone( 'most_read', __( 'Most read', 'pressylo-daily' ), 5, array( 'most_read' ) ),
		$zone( 'reader_service', __( 'For readers', 'pressylo-daily' ), 0, array( 'by_itself' ) ),
	);
}

/**
 * Settings of the look, for the Newsroom and the Customizer.
 *
 * @return array<string, array<string, mixed>>
 */
function pressylo_daily_get_appearance_fields(): array {
	return array(
		'style_preset'       => array(
			'label'   => __( 'Ready style', 'pressylo-daily' ),
			'kind'    => 'choice',
			'choices' => array(
				'classic_red'  => __( 'Classic red', 'pressylo-daily' ),
				'ocean_blue'   => __( 'Ocean blue', 'pressylo-daily' ),
				'forest_green' => __( 'Forest green', 'pressylo-daily' ),
				'ink'          => __( 'Ink', 'pressylo-daily' ),
			),
			'sets'    => array_map(
				static fn( array $style ): array => array(
					'accent_color'  => $style['accent'],
					'headline_font' => $style['font'],
				),
				PRESSYLO_DAILY_STYLES
			),
			'default' => 'classic_red',
		),
		// The plugin uses it until somebody arranges the front page.
		'front_page_layout'  => array(
			'label'   => __( 'Front page', 'pressylo-daily' ),
			'help'    => __( 'It counts until you choose another layout under "Front page".', 'pressylo-daily' ),
			'kind'    => 'choice',
			'choices' => array(
				'modern'     => __( 'Modern', 'pressylo-daily' ),
				'broadsheet' => __( 'Like a printed newspaper', 'pressylo-daily' ),
				'magazine'   => __( 'Magazine with large pictures', 'pressylo-daily' ),
				'local'      => __( 'Local news', 'pressylo-daily' ),
			),
			'default' => 'modern',
		),
		'accent_color'       => array(
			'label'   => __( 'Brand color', 'pressylo-daily' ),
			'kind'    => 'color',
			'default' => PRESSYLO_DAILY_STYLES['classic_red']['accent'],
		),
		'headline_font'      => array(
			'label'   => __( 'Headlines', 'pressylo-daily' ),
			'kind'    => 'choice',
			'choices' => array(
				'serif' => __( 'With small feet, like a printed newspaper', 'pressylo-daily' ),
				'sans'  => __( 'Plain', 'pressylo-daily' ),
			),
			'default' => 'serif',
		),
		'article_title_size' => array(
			'label'   => __( 'Article title size', 'pressylo-daily' ),
			'help'    => __( 'Only for the title on the page of an article. The front page stays as it is.', 'pressylo-daily' ),
			'kind'    => 'choice',
			'choices' => array(
				'small'  => __( 'Small', 'pressylo-daily' ),
				'normal' => __( 'Normal', 'pressylo-daily' ),
				'large'  => __( 'Large', 'pressylo-daily' ),
			),
			'default' => 'normal',
		),
		'body_font'          => array(
			'label'   => __( 'Text of articles', 'pressylo-daily' ),
			'kind'    => 'choice',
			'choices' => array(
				'sans'  => __( 'Plain', 'pressylo-daily' ),
				'serif' => __( 'With small feet, like a printed newspaper', 'pressylo-daily' ),
			),
			'default' => 'sans',
		),
		'masthead_style'     => array(
			'label'   => __( 'Name at the top', 'pressylo-daily' ),
			'kind'    => 'choice',
			'choices' => array(
				'left'     => __( 'At the side', 'pressylo-daily' ),
				'centered' => __( 'In the middle', 'pressylo-daily' ),
				'compact'  => __( 'Small', 'pressylo-daily' ),
			),
			'default' => 'left',
		),
		'color_mode'         => array(
			'label'   => __( 'Light or dark', 'pressylo-daily' ),
			'kind'    => 'choice',
			'choices' => array(
				'device' => __( 'As the device of the reader, with a switch', 'pressylo-daily' ),
				'light'  => __( 'Always light', 'pressylo-daily' ),
				'dark'   => __( 'Always dark', 'pressylo-daily' ),
			),
			'default' => 'device',
		),
		'is_header_sticky'   => array(
			'label'   => __( 'The header stays in view', 'pressylo-daily' ),
			'kind'    => 'switch',
			'default' => true,
		),
	);
}
