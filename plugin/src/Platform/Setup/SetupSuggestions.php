<?php
/**
 * What the setup proposes.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Setup;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Good answers for each kind of newspaper. Nothing is fetched.
 */
final class SetupSuggestions {

	public const KINDS = array( 'daily', 'local', 'magazine', 'own' );

	/**
	 * Sections, look and kinds of articles for each kind of newspaper. No kinds of articles means all.
	 *
	 * @return list<array{key: string, formats: list<string>, sections: list<string>, look: array<string, string>}>
	 */
	public static function get_kinds(): array {
		return array(
			array(
				'key'      => 'daily',
				'formats'  => array(),
				'sections' => array( __( 'National', 'pressylo' ), __( 'Politics', 'pressylo' ), __( 'World', 'pressylo' ), __( 'Business', 'pressylo' ), __( 'Sport', 'pressylo' ), __( 'Entertainment', 'pressylo' ), __( 'Technology', 'pressylo' ), _x( 'Health', 'section of a newspaper', 'pressylo' ), __( 'Opinion', 'pressylo' ) ),
				'look'     => array(
					'style_preset'      => 'classic_red',
					'front_page_layout' => 'modern',
				),
			),
			array(
				'key'      => 'local',
				'formats'  => array( 'standard', 'breaking', 'live_blog', 'video', 'gallery', 'opinion', 'interview', 'explainer', 'press_release', 'sponsored' ),
				'sections' => array( __( 'Our town', 'pressylo' ), __( 'Politics', 'pressylo' ), __( 'Police and courts', 'pressylo' ), __( 'Schools', 'pressylo' ), __( 'Business', 'pressylo' ), __( 'Sport', 'pressylo' ), __( 'Events', 'pressylo' ), __( 'Opinion', 'pressylo' ) ),
				'look'     => array(
					'style_preset'      => 'ocean_blue',
					'front_page_layout' => 'local',
				),
			),
			array(
				'key'      => 'magazine',
				'formats'  => array( 'standard', 'video', 'audio', 'gallery', 'opinion', 'editorial', 'analysis', 'interview', 'review', 'explainer', 'sponsored' ),
				'sections' => array( __( 'Features', 'pressylo' ), __( 'Culture', 'pressylo' ), _x( 'People', 'section of a newspaper', 'pressylo' ), __( 'Style', 'pressylo' ), __( 'Food', 'pressylo' ), __( 'Travel', 'pressylo' ), __( 'Opinion', 'pressylo' ) ),
				'look'     => array(
					'style_preset'      => 'ink',
					'masthead_style'    => 'centered',
					'front_page_layout' => 'magazine',
				),
			),
			array(
				'key'      => 'own',
				'formats'  => array(),
				'sections' => array( __( 'News', 'pressylo' ), __( 'Opinion', 'pressylo' ) ),
				'look'     => array(),
			),
		);
	}
}
