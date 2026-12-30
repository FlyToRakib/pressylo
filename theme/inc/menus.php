<?php
/**
 * Menus that fill themselves until somebody makes them by hand.
 *
 * @package Pressylo_Daily
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Prints the sections below the name of the newspaper.
 */
function pressylo_daily_show_sections(): void {
	if ( has_nav_menu( 'primary' ) ) {
		wp_nav_menu(
			array(
				'theme_location' => 'primary',
				'container'      => false,
				'depth'          => 1,
				'items_wrap'     => '<ul>%3$s</ul>',
			)
		);
		return;
	}
	$current = pressylo_daily_get_current_section();
	echo '<ul>';
	foreach ( pressylo_daily_get_sections( 10 ) as $section ) {
		printf(
			'<li><a href="%s"%s>%s</a></li>',
			esc_url( $section['url'] ),
			$section['id'] === $current ? ' aria-current="' . ( is_category( $current ) ? 'page' : 'true' ) . '"' : '',
			esc_html( $section['name'] )
		);
	}
	echo '</ul>';
}

/**
 * Section at the top level to which the present page belongs. 0 for none.
 */
function pressylo_daily_get_current_section(): int {
	$id = is_category() ? (int) get_queried_object_id() : 0;
	if ( is_singular( 'post' ) ) {
		$id = (int) ( pressylo_daily_get_article( (int) get_queried_object_id() )['section']['id'] ?? 0 );
	}
	$above = $id ? get_ancestors( $id, 'category' ) : array();
	return $above ? (int) end( $above ) : $id;
}

/**
 * Prints a column of the footer.
 *
 * @param string $place Place of the menu.
 */
function pressylo_daily_show_footer_menu( string $place ): void {
	if ( ! has_nav_menu( $place ) ) {
		return;
	}
	$name = wp_get_nav_menu_name( $place );
	echo '<nav aria-label="' . esc_attr( $name ) . '"><h2>' . esc_html( $name ) . '</h2>';
	wp_nav_menu(
		array(
			'theme_location' => $place,
			'container'      => false,
			'depth'          => 1,
			'items_wrap'     => '<ul>%3$s</ul>',
		)
	);
	echo '</nav>';
}
