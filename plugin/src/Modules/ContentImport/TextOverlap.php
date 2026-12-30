<?php
/**
 * Compares a text with its source.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\ContentImport;

use Pressylo\Modules\Articles\ArticleText;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Groups of eight words that are the same. Marked quotes do not count.
 */
final class TextOverlap {

	private const GROUP = 8;

	/**
	 * How much of a text also stands in another one.
	 *
	 * @param string $content HTML of our text.
	 * @param string $source  Plain text of the other one.
	 * @return float From 0 to 1.
	 */
	public static function measure( string $content, string $source ): float {
		$content = (string) preg_replace( '/<blockquote\b.*?<\/blockquote>/si', ' ', $content );
		$text    = (string) preg_replace( '/“[^”]{1,600}”|«[^»]{1,600}»|"[^"]{1,600}"/u', ' ', ArticleText::strip( $content ) );
		$own     = self::get_groups( $text );
		return $own ? count( array_intersect_key( $own, self::get_groups( $source ) ) ) / count( $own ) : 0.0;
	}

	/**
	 * How similar two headlines are.
	 *
	 * @param string $one   A headline.
	 * @param string $other Another one.
	 * @return float From 0 to 1.
	 */
	public static function compare_headlines( string $one, string $other ): float {
		$first  = array_flip( self::get_words( $one ) );
		$second = array_flip( self::get_words( $other ) );
		$all    = count( $first + $second );
		return $all ? count( array_intersect_key( $first, $second ) ) / $all : 0.0;
	}

	/**
	 * Groups of words that stand together.
	 *
	 * @param string $text Plain text.
	 * @return array<string, true>
	 */
	private static function get_groups( string $text ): array {
		$words  = self::get_words( $text );
		$groups = array();
		$last   = count( $words ) - self::GROUP;
		for ( $at = 0; $at <= $last; $at++ ) {
			$groups[ md5( implode( ' ', array_slice( $words, $at, self::GROUP ) ) ) ] = true;
		}
		return $groups;
	}

	/**
	 * Words in small letters.
	 *
	 * @param string $text Plain text.
	 * @return list<string>
	 */
	private static function get_words( string $text ): array {
		preg_match_all( '/[\p{L}\p{M}\p{N}]+/u', mb_strtolower( $text ), $found );
		return $found[0];
	}
}
