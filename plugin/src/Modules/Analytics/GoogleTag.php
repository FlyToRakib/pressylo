<?php
/**
 * Connects Google Analytics.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Analytics;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Off until the owner enters a number. Nothing is loaded from Google before the
 * reader agreed in the consent plugin of the website.
 */
final class GoogleTag {

	private const HANDLE = 'pressylo-google-tag';

	/**
	 * What is needed.
	 *
	 * @param VisitCounting $settings The number.
	 */
	public function __construct( private readonly VisitCounting $settings ) {
	}

	/**
	 * Adds the small script that waits for the consent.
	 */
	public function enqueue(): void {
		$id = $this->settings->read()['google_tag_id'];
		if ( '' === $id || is_user_logged_in() || is_preview() || is_customize_preview() ) {
			return;
		}
		/** This filter is documented in src/Modules/Analytics/VisitCounting.php */
		if ( true !== apply_filters( 'pressylo_may_count_visit', true ) ) {
			return;
		}
		wp_enqueue_script(
			self::HANDLE,
			plugins_url( 'assets/google-tag.js', PRESSYLO_FILE ),
			array(),
			PRESSYLO_VERSION,
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
		wp_add_inline_script( self::HANDLE, 'window.pressyloGoogleTag=' . wp_json_encode( $id ) . ';', 'before' );
	}

	/**
	 * What keeps it from working.
	 *
	 * @return list<string>
	 */
	public function find_problems(): array {
		return '' === $this->settings->read()['google_tag_id'] || function_exists( 'wp_has_consent' ) ? array() : array( __( 'Google Analytics is connected, but it does not count: a plugin that asks readers for consent is missing. It must support the WP Consent API.', 'pressylo' ) );
	}
}
