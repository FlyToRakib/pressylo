<?php
/**
 * Prints places for ads.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

use Pressylo\Platform\Access\Policy;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The server prints which ads are possible. A small script in the browser
 * chooses, so pages can be kept in a cache.
 */
final class AdSlotView {

	private const SCRIPT       = 'pressylo-ads';
	private const MOST_ADS     = 8;
	private const LEAST_HEIGHT = array(
		'text'   => 90,
		'native' => 120,
		'video'  => 170,
	);

	/**
	 * What is needed.
	 *
	 * @param AdPlacementRules $rules    What is allowed.
	 * @param AdSlots          $slots    All places.
	 * @param AdCatalog        $catalog  All ads.
	 * @param AdSettings       $settings Words and choices.
	 * @param AdNetworks       $networks Accounts.
	 * @param AdStopList       $stops    What has ended.
	 * @param Policy           $policy   Who works here.
	 */
	public function __construct(
		private readonly AdPlacementRules $rules,
		private readonly AdSlots $slots,
		private readonly AdCatalog $catalog,
		private readonly AdSettings $settings,
		private readonly AdNetworks $networks,
		private readonly AdStopList $stops,
		private readonly Policy $policy,
	) {
	}

	/**
	 * Loads script and style, only on pages that may have ads.
	 */
	public function enqueue(): void {
		if ( '' === $this->rules->get_page()->kind || ( ! $this->catalog->get() && ! $this->shows_places() ) ) {
			return;
		}
		$settings = $this->settings->read();
		$networks = array();
		foreach ( $this->rules->get_page()->allows_networks && ! $this->is_staff() ? $this->networks->get_all() : array() as $key => $network ) {
			$account = $this->networks->get_account( $key );
			if ( '' !== $account && array_filter( $this->catalog->get(), static fn( array $ad ): bool => ( $ad['data']['network'] ?? '' ) === $key ) ) {
				$networks[ $key ] = array(
					'account' => $account,
					'script'  => add_query_arg( 'ver', PRESSYLO_VERSION, $network->connector_url ),
				);
			}
		}
		$data = array(
			'label'       => $this->settings->get_label(),
			'presentedBy' => __( 'Presented by', 'pressylo' ),
			/* translators: %s: name of a person, party or company. */
			'paidBy'      => __( 'Paid for by %s', 'pressylo' ),
			'close'       => __( 'Close', 'pressylo' ),
			'stops'       => $this->stops->get_url(),
			'offset'      => (int) round( (float) get_option( 'gmt_offset' ) * 60 ),
			'waits'       => 'wait' === $settings['network_consent'],
			'isStaff'     => $this->is_staff(),
			'networks'    => (object) $networks,
			'options'     => array(
				'isPersonal' => $settings['is_personal'],
				'age'        => $settings['age_treatment'],
				'hasAutoAds' => $settings['has_auto_ads'],
			),
		);
		wp_enqueue_style( self::SCRIPT, plugins_url( 'assets/ads.css', PRESSYLO_FILE ), array(), PRESSYLO_VERSION );
		wp_enqueue_script(
			self::SCRIPT,
			plugins_url( 'assets/ads.js', PRESSYLO_FILE ),
			array(),
			PRESSYLO_VERSION,
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
		wp_add_inline_script( self::SCRIPT, 'window.pressyloAds=' . wp_json_encode( $data, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . ';', 'before' );
	}

	/**
	 * A place with its possible ads. Empty when nothing can be shown.
	 *
	 * @param string $key The place.
	 */
	public function render( string $key ): string {
		$slot = $this->slots->find( $key );
		if ( ! $slot || ! $slot['is_active'] || '' === $this->rules->get_page()->kind ) {
			return '';
		}
		$ads     = $this->choose( $slot );
		$heights = $this->get_heights( $ads, $slot );
		if ( $this->shows_places() ) {
			$heights = array_map( static fn( array $sizes ): int => $sizes ? max( array_map( static fn( string $size ): int => AdSize::read( $size )->height ?? 0, $sizes ) ) : 0, $slot['sizes'] );
			$ads     = array();
		}
		if ( ! array_filter( $heights ) ) {
			return '';
		}
		$classes = array( 'pressylo-ad' );
		$style   = '';
		foreach ( $heights as $device => $height ) {
			$style .= "--pressylo-ad-{$device}:{$height}px;";
			if ( 0 === $height ) {
				$classes[] = "pressylo-ad-not-{$device}";
			}
		}
		return sprintf(
			'<div class="%1$s" style="%2$s" data-slot="%3$s" data-name="%4$s" data-ads="%5$s"></div>',
			esc_attr( implode( ' ', $classes ) ),
			esc_attr( $style ),
			esc_attr( $key ),
			$this->is_staff() ? esc_attr( $slot['name'] ) : '',
			esc_attr( (string) wp_json_encode( $ads, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) )
		);
	}

	/**
	 * Ads that fit the page and the place.
	 *
	 * @param array<string, mixed> $slot The place.
	 * @return list<array<string, mixed>>
	 */
	private function choose( array $slot ): array {
		$page  = $this->rules->get_page();
		$found = array();
		foreach ( $this->catalog->get() as $ad ) {
			if ( ! in_array( $slot['key'], $ad['slot_keys'], true ) || ! $this->rules->allows( PriorityTier::from( $ad['tier'] ), $slot['key'] ) || ! Targeting::matches( $ad['targeting'], $page ) || ( $page->sponsor_id && $page->sponsor_id !== $ad['advertiser_id'] ) ) {
				continue;
			}
			$network = $this->networks->find( $ad['data']['network'] ?? '' );
			if ( isset( $ad['data']['network'] ) && ( ! $network || in_array( $slot['key'], $network->forbidden_slots, true ) || '' === $this->networks->get_account( $network->key ) ) ) {
				continue;
			}
			$devices = $this->find_devices( $ad, $slot );
			if ( $devices ) {
				$found[] = $ad['data'] + array( 'devices' => $devices );
			}
			if ( self::MOST_ADS === count( $found ) ) {
				break;
			}
		}
		return $found;
	}

	/**
	 * Devices on which an ad has room in a place.
	 *
	 * @param array<string, mixed> $ad   Of the catalog.
	 * @param array<string, mixed> $slot The place.
	 * @return list<string>
	 */
	private function find_devices( array $ad, array $slot ): array {
		$wanted = $ad['targeting']['devices'] ?? AdSlots::DEVICES;
		return array_values(
			array_filter(
				AdSlots::DEVICES,
				static function ( string $device ) use ( $ad, $slot, $wanted ): bool {
					$sizes = $slot['sizes'][ $device ];
					if ( ! $sizes || ! in_array( $device, $wanted, true ) ) {
						return false;
					}
					$size = 'phone' === $device && isset( $ad['data']['phoneSize'] ) ? $ad['data']['phoneSize'] : $ad['data']['size'] ?? '';
					return '' === $size || in_array( $size, $sizes, true );
				}
			)
		);
	}

	/**
	 * Height that is kept free on each device, so nothing jumps.
	 *
	 * @param list<array<string, mixed>> $ads  Possible ads.
	 * @param array<string, mixed>       $slot The place.
	 * @return array<string, int> 0 when there is no ad for it.
	 */
	private function get_heights( array $ads, array $slot ): array {
		$heights = array_fill_keys( AdSlots::DEVICES, 0 );
		foreach ( $ads as $ad ) {
			foreach ( $ad['devices'] as $device ) {
				$size               = AdSize::read( 'phone' === $device && isset( $ad['phoneSize'] ) ? $ad['phoneSize'] : $ad['size'] ?? '' );
				$most               = AdSize::read( $slot['largest'][ $device ] )->height ?? 0;
				$heights[ $device ] = max( $heights[ $device ], $size->height ?? min( $most, self::LEAST_HEIGHT[ $ad['type'] ] ?? 90 ) );
			}
		}
		return $heights;
	}

	/**
	 * Whether somebody of the ad team wants to see all places.
	 */
	private function shows_places(): bool {
		return isset( $_GET['pressylo-ad-slots'] ) && $this->is_staff(); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only shows names of places.
	}

	/**
	 * Whether a colleague looks at the page. Nobody clicks on own ads.
	 */
	private function is_staff(): bool {
		return is_user_logged_in() && $this->policy->is_staff( wp_get_current_user() );
	}
}
