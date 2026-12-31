<?php
/**
 * The language of an article.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

use Locale;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Codes such as "bn" or "en-GB". Empty is the language of the website.
 */
final class ArticleLanguage {

	private const RIGHT_TO_LEFT = array( 'ar', 'dv', 'fa', 'he', 'ps', 'sd', 'ug', 'ur', 'yi' );

	/**
	 * Schema of a code.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_schema(): array {
		return array(
			'type'      => 'string',
			'maxLength' => 20,
			'pattern'   => '^([a-z]{2,3}(-[A-Za-z0-9]{2,8})*)?$',
		);
	}

	/**
	 * Language of the website.
	 */
	public static function get_site_code(): string {
		return str_replace( '_', '-', get_locale() );
	}

	/**
	 * The part before the country.
	 *
	 * @param string $code A code. Empty for the website.
	 */
	public static function get_short_code( string $code ): string {
		return strtolower( (string) strtok( '' === $code ? self::get_site_code() : $code, '-' ) );
	}

	/**
	 * Whether it is the language of the website.
	 *
	 * @param string $code A code.
	 */
	public static function is_own( string $code ): bool {
		return self::get_short_code( $code ) === self::get_short_code( '' );
	}

	/**
	 * Whether it is written from right to left.
	 *
	 * @param string $code A code.
	 */
	public static function is_right_to_left( string $code ): bool {
		return in_array( self::get_short_code( $code ), self::RIGHT_TO_LEFT, true );
	}

	/**
	 * Its name in English.
	 *
	 * @param string $code A code. Empty for the website.
	 */
	public static function get_name( string $code ): string {
		$code = '' === $code ? self::get_site_code() : $code;
		return class_exists( Locale::class ) ? (string) Locale::getDisplayLanguage( $code, 'en' ) : $code;
	}
}
