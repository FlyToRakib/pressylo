<?php
/**
 * Whether visits are counted.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Analytics;

use Pressylo\Extension\SettingsSection;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Settings\SettingsRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Off until the owner agrees. Then nothing is loaded, answered or stored.
 */
final class VisitCounting {

	public const SECTION   = 'analytics';
	public const PARAMETER = 'pressylo-visit';

	private const OPTION = 'pressylo_visit_secret';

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
		return new SettingsSection(
			self::SECTION,
			__( 'Counting of visits', 'pressylo' ),
			'analytics',
			'manage_settings',
			InputFields::describe(
				array(
					'is_counting'       => InputFields::flag(),
					'waits_for_consent' => InputFields::flag(),
				),
				array()
			)
		);
	}

	/**
	 * Whether the owner switched it on.
	 */
	public function is_on(): bool {
		return true === ( $this->settings->get( self::SECTION )['is_counting'] ?? false );
	}

	/**
	 * Loads the small script that sends one message for each page.
	 */
	public function enqueue(): void {
		if ( ! $this->is_on() || is_user_logged_in() || is_404() || is_preview() || is_customize_preview() ) {
			return;
		}
		$data = array(
			'address' => add_query_arg( self::PARAMETER, '1', home_url( '/' ) ),
			'waits'   => true === ( $this->settings->get( self::SECTION )['waits_for_consent'] ?? false ),
		);
		wp_enqueue_script(
			self::PARAMETER,
			plugins_url( 'assets/visit.js', PRESSYLO_FILE ),
			array(),
			PRESSYLO_VERSION,
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
		wp_add_inline_script( self::PARAMETER, 'window.pressyloVisit=' . wp_json_encode( $data, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES ) . ';', 'before' );
	}

	/**
	 * Mark of a visitor for today. The secret is new every day and the old one is
	 * gone, so nobody can be followed to the next day.
	 *
	 * @param string $address Address of the computer.
	 * @param string $browser What the browser calls itself.
	 */
	public static function mark_visitor( string $address, string $browser ): string {
		$today = gmdate( 'Y-m-d' );
		$saved = get_option( self::OPTION );
		if ( ! is_array( $saved ) || ( $saved['day'] ?? '' ) !== $today || ! is_string( $saved['secret'] ?? null ) ) {
			$saved = array(
				'day'    => $today,
				'secret' => bin2hex( random_bytes( 16 ) ),
			);
			update_option( self::OPTION, $saved, true );
		}
		return substr( hash_hmac( 'sha256', "{$address}|{$browser}", $saved['secret'] ), 0, 32 );
	}
}
