<?php
/**
 * Cleans words of AI.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * They are treated like the text of a stranger.
 */
final class AiText {

	/**
	 * One line without code, not longer than allowed.
	 *
	 * @param string $text As it came.
	 * @param int    $most Most letters.
	 */
	public static function shorten( string $text, int $most ): string {
		$text = trim( sanitize_text_field( $text ) );
		// Quotation marks around everything go. One that belongs to a quote inside stays.
		if ( 1 === preg_match( '/^"([^"]*)"$/D', $text, $found ) ) {
			$text = trim( $found[1] );
		}
		if ( mb_strlen( $text ) <= $most ) {
			return $text;
		}
		$short = mb_substr( $text, 0, $most );
		$space = mb_strrpos( $short, ' ' );
		return rtrim( $space ? mb_substr( $short, 0, $space ) : $short, ' ,;:-' );
	}

	/**
	 * Several lines.
	 *
	 * @param array<int|string, mixed> $texts As they came.
	 * @param int                      $most  Most letters of each.
	 * @return list<string>
	 */
	public static function clean_list( array $texts, int $most ): array {
		return array_values( array_unique( array_filter( array_map( static fn( mixed $text ): string => is_string( $text ) ? self::shorten( $text, $most ) : '', $texts ), static fn( string $text ): bool => '' !== $text ) ) );
	}

	/**
	 * Paragraphs without code.
	 *
	 * @param string $text As it came.
	 */
	public static function clean_paragraphs( string $text ): string {
		return trim( sanitize_textarea_field( $text ) );
	}
}
