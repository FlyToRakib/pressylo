<?php
/**
 * Settings of the look: values, Customizer and the first lines of the page.
 *
 * @package Pressylo_Daily
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Ready styles. The colors were calculated: words in them can be read on every
 * background of the theme.
 */
const PRESSYLO_DAILY_STYLES = array(
	'classic_red'  => array(
		'accent' => '#b80000',
		'dark'   => '#ff8a80',
		'font'   => 'serif',
	),
	'ocean_blue'   => array(
		'accent' => '#0b4f9e',
		'dark'   => '#8ab8f5',
		'font'   => 'sans',
	),
	'forest_green' => array(
		'accent' => '#14603a',
		'dark'   => '#7ccba0',
		'font'   => 'serif',
	),
	'ink'          => array(
		'accent' => '#1f2937',
		'dark'   => '#cbd5e1',
		'font'   => 'sans',
	),
);

/**
 * Sizes of the title of an article: on a phone, growing with the screen, on a computer.
 */
const PRESSYLO_DAILY_TITLE_SIZES = array(
	'small'  => 'clamp(1.625rem, 3.3vw, 2.25rem)',
	'normal' => 'clamp(1.75rem, 3.7vw, 2.5rem)',
	'large'  => 'clamp(2rem, 4.4vw, 3rem)',
);

/**
 * Value of a setting.
 *
 * @param string $key Name of the setting.
 */
function pressylo_daily_get_setting( string $key ): string|bool {
	$field = pressylo_daily_get_appearance_fields()[ $key ];
	$value = get_theme_mod( $key, $field['default'] );
	return 'switch' === $field['kind'] ? (bool) $value : (string) $value;
}

/**
 * Colors, fonts and sizes of this website for the style files.
 */
function pressylo_daily_write_variables(): string {
	$brand  = pressylo_daily_get_brand();
	$font   = static fn( string $key ): string => 'serif' === pressylo_daily_get_setting( $key ) ? 'serif' : 'sans';
	$values = array(
		'accent'        => $brand['accent_color'],
		'accent-dark'   => $brand['accent_color_dark'],
		'headline-font' => 'var(--wp--preset--font-family--' . $font( 'headline_font' ) . ')',
		'body-font'     => 'var(--wp--preset--font-family--' . $font( 'body_font' ) . ')',
		'title-size'    => PRESSYLO_DAILY_TITLE_SIZES[ (string) pressylo_daily_get_setting( 'article_title_size' ) ] ?? PRESSYLO_DAILY_TITLE_SIZES['normal'],
	);
	$lines  = '';
	foreach ( $values as $name => $value ) {
		$lines .= "--pressylo-daily-{$name}:{$value};";
	}
	return ":root{{$lines}}";
}

/**
 * The editor shows the chosen colors and fonts as well.
 *
 * @param array<string, mixed> $settings Settings of the editor.
 * @return array<string, mixed>
 */
function pressylo_daily_add_variables_to_editor( array $settings ): array {
	$settings['styles'][] = array( 'css' => pressylo_daily_write_variables() );
	return $settings;
}
add_filter( 'block_editor_settings_all', 'pressylo_daily_add_variables_to_editor' );

/**
 * Light or dark for the whole page, when the owner has decided.
 *
 * @param string $attributes Attributes of the html element.
 */
function pressylo_daily_add_color_mode( string $attributes ): string {
	$mode = (string) pressylo_daily_get_setting( 'color_mode' );
	return is_admin() || 'device' === $mode ? $attributes : $attributes . ' data-color-mode="' . esc_attr( $mode ) . '"';
}
add_filter( 'language_attributes', 'pressylo_daily_add_color_mode' );

/**
 * What the reader has chosen counts before anything is drawn.
 */
function pressylo_daily_print_color_mode_script(): void {
	$mode = (string) pressylo_daily_get_setting( 'color_mode' );
	echo '<meta name="color-scheme" content="' . esc_attr( 'device' === $mode ? 'light dark' : $mode ) . "\">\n";
	if ( 'device' === $mode ) {
		wp_print_inline_script_tag( 'try{const m=localStorage.getItem("pressylo-daily-color-mode");if(m==="light"||m==="dark")document.documentElement.dataset.colorMode=m}catch{}' );
	}
}
add_action( 'wp_head', 'pressylo_daily_print_color_mode_script', 1 );

/**
 * The same settings in the Customizer.
 *
 * @param WP_Customize_Manager $customizer The Customizer.
 */
function pressylo_daily_register_customizer( WP_Customize_Manager $customizer ): void {
	$customizer->add_section(
		'pressylo_daily',
		array(
			'title'    => __( 'Look of the newspaper', 'pressylo-daily' ),
			'priority' => 30,
		)
	);
	foreach ( pressylo_daily_get_appearance_fields() as $key => $field ) {
		if ( 'style_preset' === $key ) {
			// It only fills the others, which needs the Newsroom. Here each one is chosen by hand.
			continue;
		}
		$customizer->add_setting(
			$key,
			array(
				'default'           => $field['default'],
				'sanitize_callback' => match ( $field['kind'] ) {
					'color'  => 'pressylo_daily_sanitize_color',
					'switch' => 'rest_sanitize_boolean',
					default  => static fn( mixed $value ): string => is_string( $value ) && isset( $field['choices'][ $value ] ) ? $value : $field['default'],
				},
			)
		);
		$control = array(
			'label'       => $field['label'],
			'description' => $field['help'] ?? '',
			'section'     => 'pressylo_daily',
			'type'        => 'switch' === $field['kind'] ? 'checkbox' : 'radio',
			'choices'     => $field['choices'] ?? array(),
		);
		if ( 'color' === $field['kind'] ) {
			$customizer->add_control( new WP_Customize_Color_Control( $customizer, $key, array_intersect_key( $control, array_flip( array( 'label', 'section' ) ) ) ) );
		} else {
			$customizer->add_control( $key, $control );
		}
	}
}
add_action( 'customize_register', 'pressylo_daily_register_customizer' );

/**
 * Only a color on which white words can be read.
 *
 * @param mixed $value What was chosen.
 */
function pressylo_daily_sanitize_color( mixed $value ): string|WP_Error {
	$color = is_string( $value ) ? strtolower( (string) sanitize_hex_color( $value ) ) : '';
	if ( 7 !== strlen( $color ) ) {
		return new WP_Error( 'invalid_color', __( 'This is not a color.', 'pressylo-daily' ) );
	}
	if ( pressylo_daily_get_brightness( $color ) > 0.183 ) {
		return new WP_Error( 'invalid_color', __( 'White words on this color could not be read. Please choose a darker one.', 'pressylo-daily' ) );
	}
	return $color;
}

/**
 * How bright a color is, from 0 to 1, by the rule of the WCAG.
 *
 * @param string $color E.g. "#b80000".
 */
function pressylo_daily_get_brightness( string $color ): float {
	$parts = array_map(
		static function ( string $part ): float {
			$value = hexdec( $part ) / 255;
			return $value <= 0.04045 ? $value / 12.92 : ( ( $value + 0.055 ) / 1.055 ) ** 2.4;
		},
		str_split( substr( $color, 1 ), 2 )
	);
	return 0.2126 * $parts[0] + 0.7152 * $parts[1] + 0.0722 * $parts[2];
}

/**
 * Carries the settings over when somebody changes to a child theme or back.
 *
 * @param string   $old_name  Name of the theme before.
 * @param WP_Theme $old_theme The theme before.
 */
function pressylo_daily_keep_settings( string $old_name, WP_Theme $old_theme ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundBeforeLastUsed -- From WordPress.
	$old = get_option( 'theme_mods_' . $old_theme->get_stylesheet() );
	if ( get_template() !== $old_theme->get_template() || ! is_array( $old ) ) {
		return;
	}
	foreach ( array_keys( pressylo_daily_get_appearance_fields() ) as $key ) {
		if ( isset( $old[ $key ] ) && null === get_theme_mod( $key, null ) ) {
			set_theme_mod( $key, $old[ $key ] );
		}
	}
}
add_action( 'after_switch_theme', 'pressylo_daily_keep_settings', 10, 2 );
