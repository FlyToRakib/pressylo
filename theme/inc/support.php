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
	 * @since 0.1.0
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
			'appearance_fields'  => pressylo_daily_get_appearance_fields(),
		)
	);
	add_theme_support( 'pressylo', $support );
}
add_action( 'init', 'pressylo_daily_declare_support', 5 );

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
		'style_preset'     => array(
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
		'accent_color'     => array(
			'label'   => __( 'Brand color', 'pressylo-daily' ),
			'kind'    => 'color',
			'default' => PRESSYLO_DAILY_STYLES['classic_red']['accent'],
		),
		'headline_font'    => array(
			'label'   => __( 'Headlines', 'pressylo-daily' ),
			'kind'    => 'choice',
			'choices' => array(
				'serif' => __( 'With small feet, like a printed newspaper', 'pressylo-daily' ),
				'sans'  => __( 'Plain', 'pressylo-daily' ),
			),
			'default' => 'serif',
		),
		'body_font'        => array(
			'label'   => __( 'Text of articles', 'pressylo-daily' ),
			'kind'    => 'choice',
			'choices' => array(
				'sans'  => __( 'Plain', 'pressylo-daily' ),
				'serif' => __( 'With small feet, like a printed newspaper', 'pressylo-daily' ),
			),
			'default' => 'sans',
		),
		'masthead_style'   => array(
			'label'   => __( 'Name at the top', 'pressylo-daily' ),
			'kind'    => 'choice',
			'choices' => array(
				'left'     => __( 'At the side', 'pressylo-daily' ),
				'centered' => __( 'In the middle', 'pressylo-daily' ),
				'compact'  => __( 'Small', 'pressylo-daily' ),
			),
			'default' => 'left',
		),
		'color_mode'       => array(
			'label'   => __( 'Light or dark', 'pressylo-daily' ),
			'kind'    => 'choice',
			'choices' => array(
				'device' => __( 'As the device of the reader, with a switch', 'pressylo-daily' ),
				'light'  => __( 'Always light', 'pressylo-daily' ),
				'dark'   => __( 'Always dark', 'pressylo-daily' ),
			),
			'default' => 'device',
		),
		'is_header_sticky' => array(
			'label'   => __( 'The header stays in view', 'pressylo-daily' ),
			'kind'    => 'switch',
			'default' => true,
		),
	);
}
