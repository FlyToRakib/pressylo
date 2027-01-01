<?php
/**
 * Settings for search engines and AI search.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Seo;

use Pressylo\Extension\SettingsSection;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Settings\SettingsRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What the owner decides about being found.
 */
final class SearchSettings {

	public const SECTION = 'search';

	/**
	 * What is needed.
	 *
	 * @param SettingsRepository $settings All settings.
	 */
	public function __construct( private readonly SettingsRepository $settings ) {
	}

	/**
	 * Describes the settings.
	 */
	public static function describe_section(): SettingsSection {
		return new SettingsSection( self::SECTION, __( 'Search and AI search', 'pressylo' ), 'seo', 'manage_search_access', InputFields::describe( self::get_fields(), array() ), self::check( ... ) );
	}

	/**
	 * Its fields.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		return array(
			// Exactly as Google News shows it.
			'news_name'            => InputFields::text( 200 ),
			'google_code'          => InputFields::text( 100 ),
			'bing_code'            => InputFields::text( 100 ),
			'is_sponsored_indexed' => array( 'default' => true ) + InputFields::flag(),
			'hidden_section_ids'   => InputFields::ids( 200 ),
			'quiet_section_ids'    => InputFields::ids( 200 ),
			'short_section_ids'    => InputFields::ids( 200 ),
			// Until somebody chooses here, the choice of WordPress counts.
			// Not with get_option(): in a feed, that asks this setting.
			'feed_text'            => array( 'default' => empty( wp_load_alloptions()['rss_use_excerpt'] ) ? 'full' : 'short' ) + InputFields::choice( array( 'full', 'short' ) ),
			'refused_robots'       => array(
				'type'        => 'array',
				'items'       => InputFields::choice( array_keys( RobotCatalog::ROBOTS ) ),
				'uniqueItems' => true,
				'default'     => array(),
			),
			'has_index_now'        => InputFields::flag(),
			'has_llms_txt'         => InputFields::flag(),
			// Our own links are always tried. This one asks other websites.
			'checks_other_links'   => InputFields::flag(),
		);
	}

	/**
	 * All of them.
	 *
	 * @return array<string, mixed>
	 */
	public function read(): array {
		return $this->settings->get( self::SECTION );
	}

	/**
	 * Refuses codes that are none.
	 *
	 * @param array<string, mixed> $values New values.
	 * @throws ActionException When one is wrong.
	 */
	private static function check( array $values ): void {
		$problems = array();
		foreach ( array( 'google_code', 'bing_code' ) as $field ) {
			if ( 1 !== preg_match( '/^[A-Za-z0-9_-]*$/D', (string) ( $values[ $field ] ?? '' ) ) ) {
				$problems[ $field ] = esc_html__( 'Enter only the code between the quotation marks after "content=".', 'pressylo' );
			}
		}
		if ( $problems ) {
			throw ActionException::invalid_input( $problems ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Escaped above.
		}
	}
}
