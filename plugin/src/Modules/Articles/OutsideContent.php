<?php
/**
 * Videos and posts of other websites load only after a click.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

use Pressylo\Core\Container;
use Pressylo\Platform\Settings\SettingsRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Until then the browser of a reader asks nothing there, so nobody else learns
 * of the visit. The publication switches it on.
 */
final class OutsideContent {

	private const HANDLE = 'pressylo-outside-content';

	/**
	 * Names of the big services. Others are called by their address.
	 */
	private const NAMES = array(
		'youtube.com'     => 'YouTube',
		'youtu.be'        => 'YouTube',
		'vimeo.com'       => 'Vimeo',
		'dailymotion.com' => 'Dailymotion',
		'x.com'           => 'X',
		'twitter.com'     => 'X',
		'facebook.com'    => 'Facebook',
		'instagram.com'   => 'Instagram',
		'tiktok.com'      => 'TikTok',
		'spotify.com'     => 'Spotify',
		'soundcloud.com'  => 'SoundCloud',
		'bsky.app'        => 'Bluesky',
	);

	/**
	 * Connects it with WordPress.
	 *
	 * @param Container $container Services.
	 */
	public static function register( Container $container ): void {
		add_filter(
			'embed_oembed_html',
			static fn( mixed $html, mixed $url ): mixed => is_string( $html ) && is_string( $url ) && self::is_for_readers() && $container->get( SettingsRepository::class )->get( EditorialSettings::SECTION )['loads_outside_after_click'] ? self::wrap( $html, $url ) : $html,
			100,
			2
		);
	}

	/**
	 * Puts the content into a box with a button.
	 *
	 * @param string $html What the other website gave.
	 * @param string $url  Address of the content.
	 */
	public static function wrap( string $html, string $url ): string {
		$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		// A plain link loads nothing.
		if ( '' === $host || wp_parse_url( home_url(), PHP_URL_HOST ) === $host || 1 !== preg_match( '/<(iframe|script|img|embed|object|video|audio)\b/i', $html ) || str_contains( $html, 'pressylo-outside-content' ) ) {
			return $html;
		}
		$name = self::find_name( $host );
		wp_enqueue_style( self::HANDLE, plugins_url( 'assets/outside-content.css', PRESSYLO_FILE ), array(), PRESSYLO_VERSION );
		wp_enqueue_script(
			self::HANDLE,
			plugins_url( 'assets/outside-content.js', PRESSYLO_FILE ),
			array(),
			PRESSYLO_VERSION,
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
		// On one line, so WordPress adds no paragraphs.
		return '<div class="pressylo-outside-content"><p>'
			/* translators: %s: name of a website, for example "YouTube". */
			. esc_html( sprintf( __( 'This content comes from %s. It learns of your visit when you load it.', 'pressylo' ), $name ) )
			. '</p><p><button type="button" hidden>'
			/* translators: %s: name of a website, for example "YouTube". */
			. esc_html( sprintf( __( 'Load from %s', 'pressylo' ), $name ) )
			. '</button> <a href="' . esc_url( $url ) . '" rel="noopener nofollow">'
			/* translators: %s: name of a website, for example "YouTube". */
			. esc_html( sprintf( __( 'Open at %s', 'pressylo' ), $name ) )
			. '</a></p><template>' . str_replace( array( "\r", "\n" ), ' ', $html ) . '</template></div>';
	}

	/**
	 * What readers call a website.
	 *
	 * @param string $host Its name in the address.
	 */
	private static function find_name( string $host ): string {
		foreach ( self::NAMES as $address => $name ) {
			if ( $host === $address || str_ends_with( $host, ".{$address}" ) ) {
				return $name;
			}
		}
		return str_starts_with( $host, 'www.' ) ? substr( $host, 4 ) : $host;
	}

	/**
	 * Whether a page of the website is made, and not a feed or an answer for a program.
	 */
	private static function is_for_readers(): bool {
		return ! is_admin() && ! is_feed() && ! wp_is_serving_rest_request() && ! wp_doing_ajax() && ! wp_doing_cron();
	}
}
