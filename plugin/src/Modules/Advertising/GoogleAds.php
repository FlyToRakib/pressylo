<?php
/**
 * Google AdSense and Google Ad Manager.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

use Pressylo\Extension\AdNetwork;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Google is asked only when a number is entered here.
 */
final class GoogleAds {

	public const ADSENSE    = 'google_adsense';
	public const AD_MANAGER = 'google_ad_manager';

	/**
	 * AdSense fills places that are not sold.
	 */
	public static function describe_adsense(): AdNetwork {
		return new AdNetwork(
			self::ADSENSE,
			__( 'Google AdSense', 'pressylo' ),
			'advertising',
			__( 'Publisher ID', 'pressylo' ),
			'^pub-\\d{16}$',
			__( 'It looks like pub-1234567890123456. You find it in AdSense under Account, Settings.', 'pressylo' ),
			__( 'Ad unit ID', 'pressylo' ),
			'^\\d{8,12}$',
			__( 'The number behind "data-ad-slot" in the code of the ad unit, e.g. 1234567890.', 'pressylo' ),
			plugins_url( 'assets/ads-google-adsense.js', PRESSYLO_FILE ),
			'google.com, %s, DIRECT, f08c47fec0942fa0',
			// Google allows a fixed place on phones only as its own anchor ad.
			array( 'phone_sticky', 'sponsor_line', 'newsletter_inline' )
		);
	}

	/**
	 * Ad Manager delivers what an agency sold.
	 */
	public static function describe_ad_manager(): AdNetwork {
		return new AdNetwork(
			self::AD_MANAGER,
			__( 'Google Ad Manager', 'pressylo' ),
			'advertising',
			__( 'Network code', 'pressylo' ),
			'^\\d{4,12}$',
			__( 'A number. You find it in Ad Manager under Admin, Global settings.', 'pressylo' ),
			__( 'Code of the ad unit', 'pressylo' ),
			'^[A-Za-z0-9_.\\-\/*!<:()\\\\]{1,100}$',
			__( 'The name of the ad unit as Ad Manager writes it, e.g. front/top.', 'pressylo' ),
			plugins_url( 'assets/ads-google-ad-manager.js', PRESSYLO_FILE ),
			'',
			array( 'phone_sticky', 'sponsor_line', 'newsletter_inline' )
		);
	}
}
