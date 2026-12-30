<?php
/**
 * Words of the app in other languages.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Newsroom;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WordPress keeps one file of words for each script. The app loads its screens
 * later by itself, so it gets all words at once. The browser keeps them.
 */
final class NewsroomTranslations {

	/**
	 * Changes when the words change. Empty when there are none.
	 *
	 * @param string $locale E.g. "bn_BD".
	 */
	public static function get_version( string $locale ): string {
		$files = array_merge( ...array_values( self::find_files( $locale ) ) );
		return $files ? substr( hash( 'sha256', implode( '|', array_map( static fn( string $file ): string => $file . filemtime( $file ), $files ) ) ), 0, 12 ) : '';
	}

	/**
	 * Adds the languages that the plugin itself brings along, so that nobody has to install them in WordPress first.
	 *
	 * Not in wp-admin: there WordPress would believe that its own words are installed, and would never fetch them.
	 *
	 * @param string[] $languages Languages that WordPress has.
	 * @return list<string>
	 */
	public static function add_own_languages( array $languages ): array {
		static $own = null;
		if ( is_admin() ) {
			return array_values( $languages );
		}
		if ( null === $own ) {
			$files = glob( dirname( PRESSYLO_FILE ) . '/languages/pressylo-*.l10n.php' );
			$own   = array_map( static fn( string $file ): string => substr( basename( $file, '.l10n.php' ), strlen( 'pressylo-' ) ), $files ? $files : array() );
		}
		return array_values( array_unique( array( ...$languages, ...$own ) ) );
	}

	/**
	 * Script that hands all words to WordPress' own translation library.
	 *
	 * @param string $locale E.g. "bn_BD".
	 */
	public static function create_script( string $locale ): string {
		$script = '';
		foreach ( self::find_files( $locale ) as $domain => $files ) {
			$words = array();
			foreach ( $files as $file ) {
				$content = wp_json_file_decode( $file, array( 'associative' => true ) );
				$found   = $content['locale_data']['messages'] ?? $content['locale_data'][ $domain ] ?? array();
				// Words of the website's owner come last and win.
				$words = array_replace( $words, is_array( $found ) ? $found : array() );
			}
			if ( $words ) {
				$words[''] = ( $words[''] ?? array() ) + array( 'domain' => $domain );
				$script   .= 'wp.i18n.setLocaleData(' . wp_json_encode( $words, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE ) . ',' . wp_json_encode( $domain ) . ");\n";
			}
		}
		return $script;
	}

	/**
	 * Text domains of the plugin and of add-ons.
	 *
	 * @return list<string>
	 */
	public static function get_domains(): array {
		return array_keys( self::get_folders() );
	}

	/**
	 * Folders with words of the app by text domain.
	 *
	 * @return array<string, string>
	 */
	private static function get_folders(): array {
		/**
		 * Folders with words of the app by text domain. An add-on names its own,
		 * otherwise its screens stay in English.
		 *
		 * @param array<string, string> $folders Folder by text domain.
		 */
		$folders = apply_filters( 'pressylo_newsroom_word_folders', array( 'pressylo' => dirname( PRESSYLO_FILE ) . '/languages' ) );
		return array_filter( is_array( $folders ) ? $folders : array(), static fn( mixed $folder, mixed $domain ): bool => is_string( $folder ) && 1 === preg_match( '/^[a-z0-9-]+$/D', (string) $domain ), ARRAY_FILTER_USE_BOTH );
	}

	/**
	 * Files with words by text domain, first the ones of the plugin itself.
	 *
	 * @param string $locale E.g. "bn_BD".
	 * @return array<string, list<string>>
	 */
	private static function find_files( string $locale ): array {
		if ( 1 !== preg_match( '/^[a-z]{2,3}(_[A-Za-z0-9]+)*$/D', $locale ) ) {
			return array();
		}
		$files = array();
		foreach ( self::get_folders() as $domain => $folder ) {
			$files[ $domain ] = array();
			foreach ( array( $folder, WP_LANG_DIR . '/plugins' ) as $directory ) {
				$found = glob( "{$directory}/{$domain}-{$locale}-*.json" );
				array_push( $files[ $domain ], ...( $found ? $found : array() ) );
			}
		}
		return $files;
	}
}
