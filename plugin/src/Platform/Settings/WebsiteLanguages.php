<?php
/**
 * Languages that can be chosen.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Settings;

use Pressylo\Platform\Actions\ActionException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * English, what WordPress has, and what the plugin brings along. WordPress' own
 * words for the last ones are fetched from WordPress.org when somebody chooses one.
 */
final class WebsiteLanguages {

	/**
	 * All that can be chosen.
	 *
	 * @return list<string>
	 */
	public static function get_all(): array {
		return array_values( array_unique( array( 'en_US', get_locale(), ...get_available_languages(), ...self::get_own() ) ) );
	}

	/**
	 * The ones that the plugin brings along, e.g. "bn_BD".
	 *
	 * @return list<string>
	 */
	public static function get_own(): array {
		static $own = null;
		if ( null === $own ) {
			$files = glob( dirname( PRESSYLO_FILE ) . '/languages/pressylo-*.l10n.php' );
			$own   = array_map( static fn( string $file ): string => substr( basename( $file, '.l10n.php' ), strlen( 'pressylo-' ) ), $files ? $files : array() );
		}
		return $own;
	}

	/**
	 * Makes sure that WordPress has a language before it is saved. Can take some
	 * seconds, so never inside of a transaction.
	 *
	 * @param string $locale E.g. "bn_BD".
	 * @param string $field  Field of the form, for the message.
	 * @throws ActionException When it is not known or cannot be fetched.
	 */
	public static function install( string $locale, string $field ): void {
		if ( 'en_US' === $locale || in_array( $locale, get_available_languages(), true ) ) {
			return;
		}
		// Nobody can make the website fetch anything else.
		if ( ! in_array( $locale, self::get_own(), true ) ) {
			throw ActionException::invalid_input( array( $field => esc_html__( 'Please choose a language from the list.', 'pressylo' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Name of a field, written in the code.
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/misc.php';
		require_once ABSPATH . 'wp-admin/includes/translation-install.php';
		if ( ! wp_can_install_language_pack() ) {
			throw ActionException::invalid_input( array( $field => esc_html__( 'This website is not allowed to install languages by itself. Please ask the person who looks after the server to install this one in WordPress.', 'pressylo' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Name of a field, written in the code.
		}
		if ( wp_download_language_pack( $locale ) !== $locale ) {
			throw ActionException::invalid_input( array( $field => esc_html__( 'The language could not be fetched from WordPress.org. Please try again later.', 'pressylo' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Name of a field, written in the code.
		}
	}
}
