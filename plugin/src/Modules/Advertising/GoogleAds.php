<?php
/**
 * Google AdSense and Google Ad Manager.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

use Pressylo\Extension\AdNetwork;
use Pressylo\Platform\Http\SiteRoot;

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
	 * What keeps the reader of Google away. It looks at each page with ads,
	 * and follows only rules that name it.
	 *
	 * @param string $robots Text of robots.txt.
	 * @return list<string>
	 */
	public static function find_problems( string $robots ): array {
		$names    = array();
		$is_rule  = false;
		$problems = array();
		foreach ( explode( "\n", $robots ) as $line ) {
			list( $field, $value ) = array_pad( array_map( trim( ... ), explode( ':', strtolower( explode( '#', $line )[0] ), 2 ) ), 2, '' );
			if ( 'user-agent' === $field ) {
				$names   = $is_rule ? array( $value ) : array( ...$names, $value );
				$is_rule = false;
			} elseif ( '' !== $field ) {
				$is_rule = true;
				if ( 'disallow' === $field && in_array( $value, array( '/', '/*' ), true ) && in_array( 'mediapartners-google', $names, true ) ) {
					$problems[] = __( 'robots.txt keeps "Mediapartners-Google" away. Google cannot read your pages, so it has no fitting ads. Take this rule out.', 'pressylo' );
				}
			}
		}
		return $problems;
	}

	/**
	 * Text of robots.txt as robots get it.
	 */
	public static function read_robots(): string {
		$file = SiteRoot::get_path( 'robots.txt' );
		return is_file( $file ) ? (string) file_get_contents( $file ) : (string) apply_filters( 'robots_txt', "User-agent: *\n", (bool) get_option( 'blog_public' ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- A file on this server, and the filter of WordPress.
	}

	/**
	 * What the privacy page says about Google.
	 */
	public static function get_privacy_text(): string {
		return __( 'Ads of Google: Google and other companies use cookies to choose ads by earlier visits to this and other websites. You can switch off personal ads of Google at https://www.google.com/settings/ads, and those of many other companies at https://www.aboutads.info/choices/.', 'pressylo' );
	}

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
