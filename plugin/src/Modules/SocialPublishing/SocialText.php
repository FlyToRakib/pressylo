<?php
/**
 * Words of a post.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\SocialPublishing;

use Pressylo\Extension\SocialNetwork;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Made when the post is sent, so a changed headline is right.
 */
final class SocialText {

	/**
	 * Fills the places of a text. Too long texts lose words of the summary and of the headline, never the address.
	 *
	 * @param string                $text    With places such as "{headline}".
	 * @param array<string, string> $values  "headline", "summary", "section" and "url".
	 * @param SocialNetwork         $network Counts the characters.
	 */
	public static function fill( string $text, array $values, SocialNetwork $network ): string {
		$limit = $network->get_text_limit();
		foreach ( array( '', 'summary', 'headline' ) as $shorter ) {
			do {
				$result = self::replace( $text, $values );
				if ( $network->count_text( $result ) <= $limit ) {
					return $result;
				}
				$words = '' === $shorter ? array() : explode( ' ', rtrim( $values[ $shorter ], '…' ) );
				array_pop( $words );
				if ( '' !== $shorter ) {
					$values[ $shorter ] = $words ? implode( ' ', $words ) . '…' : '';
				}
			} while ( $words );
		}
		return self::replace( $text, $values );
	}

	/**
	 * Puts the values in.
	 *
	 * @param string                $text   The text.
	 * @param array<string, string> $values Values by name of the place.
	 */
	private static function replace( string $text, array $values ): string {
		$places = array();
		foreach ( $values as $name => $value ) {
			$places[ "{{$name}}" ] = $value;
		}
		return trim( (string) preg_replace( "/\n{3,}/", "\n\n", strtr( $text, $places ) ) );
	}
}
