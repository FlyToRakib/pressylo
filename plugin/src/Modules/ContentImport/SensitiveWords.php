<?php
/**
 * Subjects that always need a person.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\ContentImport;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Death, crime, children, health, elections and religion. A simple list: it
 * finds too much rather than too little.
 */
final class SensitiveWords {

	private const ENGLISH = 'dead|death|deaths|died|dies|killed|kills|killing|murder|murdered|suicide|rape|raped|sexual|abuse|abused|assault|arrested|suspect|accused|convicted|charged with|terror|terrorist|terrorism|bomb|bombing|massacre|kidnapped|minor girl|minor boy|child victim|underage|cancer|vaccine|vaccines|cure|overdose|epidemic|pandemic|election|elections|ballot|vote rigging|blasphemy|sectarian|communal violence|riot|riots|ethnic|genocide|war crime|war crimes';

	private const BANGLA = 'নিহত|মৃত্যু|মারা গেছে|মারা যান|লাশ|মরদেহ|খুন|হত্যা|আত্মহত্যা|ধর্ষণ|ধর্ষিত|যৌন|নির্যাতন|গ্রেপ্তার|গ্রেফতার|আটক|আসামি|অভিযুক্ত|সন্ত্রাস|জঙ্গি|বোমা|অপহরণ|শিশু|কিশোরী|ক্যানসার|ক্যান্সার|টিকা|মহামারি|মহামারী|নির্বাচন|ভোট|ধর্ম অবমাননা|সাম্প্রদায়িক|দাঙ্গা|গণহত্যা|যুদ্ধাপরাধ';

	/**
	 * The first sensitive word of a text.
	 *
	 * @param string $text Plain text.
	 * @return string Empty when there is none.
	 */
	public static function find( string $text ): string {
		$text = mb_strtolower( $text );
		/**
		 * More words that make an imported article wait for a person.
		 *
		 * @since 0.1.0
		 *
		 * @param list<string> $words Words in small letters.
		 */
		$more = apply_filters( 'pressylo_sensitive_words', array() );
		foreach ( is_array( $more ) ? array_filter( $more, is_string( ... ) ) : array() as $word ) {
			if ( '' !== $word && str_contains( $text, mb_strtolower( $word ) ) ) {
				return $word;
			}
		}
		// Words of Bangla get endings, so the end is open.
		$has_word = preg_match( '/(?<![\p{L}\p{M}])(?:(?:' . self::ENGLISH . ')(?![\p{L}\p{M}])|(?:' . self::BANGLA . '))/u', $text, $found );
		return 1 === $has_word ? $found[0] : '';
	}
}
