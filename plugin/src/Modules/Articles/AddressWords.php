<?php
/**
 * Words of a headline for an address.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Three to six short words in Latin letters. Other scripts would become long
 * codes when somebody shares the address.
 */
final class AddressWords {

	private const MOST_WORDS   = 6;
	private const FEWEST_WORDS = 3;
	private const MOST_LETTERS = 60;

	/**
	 * English words that say nothing alone.
	 */
	private const SMALL_WORDS = array( 'a', 'an', 'the', 'of', 'in', 'on', 'at', 'to', 'for', 'and', 'or', 'is', 'are', 'was', 'were', 'be', 'by', 'with', 'as', 'from', 'its', 'it', 'that', 'this' );

	/**
	 * Bangla consonants. Each one is followed by an "o" unless a sign says otherwise.
	 */
	private const CONSONANTS = array(
		'ক'  => 'k',
		'খ'  => 'kh',
		'গ'  => 'g',
		'ঘ'  => 'gh',
		'ঙ'  => 'ng',
		'চ'  => 'ch',
		'ছ'  => 'chh',
		'জ'  => 'j',
		'ঝ'  => 'jh',
		'ঞ'  => 'n',
		'ট'  => 't',
		'ঠ'  => 'th',
		'ড'  => 'd',
		'ঢ'  => 'dh',
		'ণ'  => 'n',
		'ত'  => 't',
		'থ'  => 'th',
		'দ'  => 'd',
		'ধ'  => 'dh',
		'ন'  => 'n',
		'প'  => 'p',
		'ফ'  => 'f',
		'ব'  => 'b',
		'ভ'  => 'bh',
		'ম'  => 'm',
		'য'  => 'j',
		'র'  => 'r',
		'ল'  => 'l',
		'শ'  => 'sh',
		'ষ'  => 'sh',
		'স'  => 's',
		'হ'  => 'h',
		'ড়' => 'r',
		'ঢ়' => 'rh',
		'য়' => 'y',
	);

	private const VOWEL_SIGNS = array(
		'া' => 'a',
		'ি' => 'i',
		'ী' => 'i',
		'ু' => 'u',
		'ূ' => 'u',
		'ৃ' => 'ri',
		'ে' => 'e',
		'ৈ' => 'oi',
		'ো' => 'o',
		'ৌ' => 'ou',
	);

	/**
	 * Letters and signs that stand alone.
	 */
	private const OTHERS = array(
		'অ' => 'o',
		'আ' => 'a',
		'ই' => 'i',
		'ঈ' => 'i',
		'উ' => 'u',
		'ঊ' => 'u',
		'ঋ' => 'ri',
		'এ' => 'e',
		'ঐ' => 'oi',
		'ও' => 'o',
		'ঔ' => 'ou',
		'ং' => 'ng',
		'ঃ' => '',
		'ঁ' => '',
		'ৎ' => 't',
		'০' => '0',
		'১' => '1',
		'২' => '2',
		'৩' => '3',
		'৪' => '4',
		'৫' => '5',
		'৬' => '6',
		'৭' => '7',
		'৮' => '8',
		'৯' => '9',
	);

	private const JOINER = '্';

	/**
	 * Finds the words.
	 *
	 * @param string $headline Headline in any language.
	 * @return string E.g. "gopalgonj-mosjide-maiking". Empty when no letter can be written in Latin.
	 */
	public static function create( string $headline ): string {
		$text  = self::write_in_latin( wp_strip_all_tags( $headline ) );
		$text  = strtolower( (string) preg_replace( array( "/['’`]/u", '/[^A-Za-z0-9]+/' ), array( '', ' ' ), $text ) );
		$words = array_values( array_filter( explode( ' ', $text ), static fn( string $word ): bool => '' !== $word ) );
		$long  = array_values( array_diff( $words, self::SMALL_WORDS ) );
		$words = array_slice( count( $long ) >= self::FEWEST_WORDS ? $long : $words, 0, self::MOST_WORDS );
		$slug  = implode( '-', $words );
		if ( strlen( $slug ) <= self::MOST_LETTERS ) {
			return $slug;
		}
		// Ends with a whole word.
		$slug = substr( $slug, 0, self::MOST_LETTERS + 1 );
		$end  = strrpos( $slug, '-' );
		return substr( $slug, 0, false === $end ? self::MOST_LETTERS : $end );
	}

	/**
	 * Writes Bangla by our own rules, and other scripts with the help of PHP when it has them.
	 *
	 * @param string $text Any text.
	 */
	private static function write_in_latin( string $text ): string {
		$text = str_replace( array( 'ড়', 'ঢ়', 'য়' ), array( 'ড়', 'ঢ়', 'য়' ), $text );
		$text = (string) preg_replace_callback( '/\p{Bengali}+/u', static fn( array $found ): string => self::write_bangla_word( $found[0] ), $text );
		$text = remove_accents( $text );
		if ( 1 === preg_match( '/[^\x00-\x7F]/', $text ) && function_exists( 'transliterator_transliterate' ) ) {
			$changed = transliterator_transliterate( 'Any-Latin; Latin-ASCII', $text );
			$text    = is_string( $changed ) ? $changed : $text;
		}
		return $text;
	}

	/**
	 * One word as people say it: the silent "o" at its end and between two
	 * open syllables is left out.
	 *
	 * @param string $word Bangla letters.
	 */
	private static function write_bangla_word( string $word ): string {
		$letters = mb_str_split( $word );
		$count   = count( $letters );
		$latin   = '';
		// Whether the part before ends with a vowel.
		$is_open = false;
		for ( $place = 0; $place < $count; $place++ ) {
			$letter = $letters[ $place ];
			$next   = $letters[ $place + 1 ] ?? '';
			if ( ! isset( self::CONSONANTS[ $letter ] ) ) {
				$latin  .= self::VOWEL_SIGNS[ $letter ] ?? self::OTHERS[ $letter ] ?? '';
				$is_open = isset( self::VOWEL_SIGNS[ $letter ] ) || 1 === preg_match( '/[অ-ঔ]/u', $letter );
				continue;
			}
			$before = $letters[ $place - 1 ] ?? '';
			// Behind another consonant these two only make it longer or softer.
			$latin .= self::JOINER === $before && 'য' === $letter ? 'y' : self::CONSONANTS[ $letter ];
			if ( self::JOINER === $next || isset( self::VOWEL_SIGNS[ $next ] ) ) {
				$is_open = false;
				continue;
			}
			$is_joined = self::JOINER === $before;
			$after     = $letters[ $place + 2 ] ?? '';
			if ( '' === $next ) {
				$is_silent = ! $is_joined || in_array( $letters[ $place - 2 ] ?? '', array( 'ঞ', 'ন', 'ণ', 'ম', 'ঙ', 'র', 'ল' ), true );
			} else {
				// The consonant after it carries a vowel of its own.
				$is_silent = $is_open && ! $is_joined && isset( self::CONSONANTS[ $next ] ) && '' !== $after && self::JOINER !== $after;
			}
			$latin  .= $is_silent ? '' : 'o';
			$is_open = ! $is_silent;
		}
		return $latin;
	}
}
