<?php
/**
 * All Bangla letter combinations that can occur in a syllable, compared
 * glyph by glyph with HarfBuzz.
 *
 * Usage: php combinations.php words
 *        php combinations.php compare <words.txt> <expected.json> <weight>
 *
 * @package Pressylo
 */

declare( strict_types=1 );

use Pressylo\Text\Font\TrueType;
use Pressylo\Text\Layout\Unicode;
use Pressylo\Text\Shaping\Face;
use Pressylo\Text\Shaping\Run;
use Pressylo\Text\Shaping\Shaper;

require __DIR__ . '/autoload.php';

if ( 'words' === $argv[1] ) {
	$letters = mb_str_split( 'কখগঘঙচছজঝঞটঠডঢণতথদধনপফবভমযরলশষসহ' );
	$letters = array_merge( $letters, array( "\u{09DC}", "\u{09DD}", "\u{09DF}", "\u{09A1}\u{09BC}", "\u{09AF}\u{09BC}", 'ৎ' ) );
	$vowels  = array( '', 'া', 'ি', 'ী', 'ু', 'ূ', 'ৃ', 'ে', 'ৈ', "\u{09CB}", "\u{09CC}", "\u{09C7}\u{09BE}" );
	$signs   = array( '', 'ঁ', 'ং', 'ঃ' );
	$words   = array( 'অ্যাপ', 'এ্যা', 'র‍্যাব', 'র‍্যু', 'ক্‌ষ', 'উদ্‌যাপন', 'স্ট্রিট', 'বন্দ্যোপাধ্যায়', 'কর্ত্রী', 'সূর্য্য', 'লক্ষ্ম্যু', 'মর্ত্যু', 'স্ত্র্যু' );
	foreach ( $letters as $one ) {
		foreach ( $vowels as $vowel ) {
			foreach ( $signs as $sign ) {
				$words[] = $one . $vowel . $sign;
			}
			$words[] = 'র্' . $one . $vowel;
			$words[] = 'র্' . $one . '্য' . $vowel;
			$words[] = $one . '্র্য' . $vowel;
			foreach ( $letters as $two ) {
				$words[] = $one . '্' . $two . $vowel;
			}
		}
	}
	// Three letters: the ones that newspapers use.
	foreach ( array( 'ক্ষ্ম', 'ক্ষ্ণ', 'ক্ট্র', 'ক্ষ্য', 'ঙ্ক্ষ', 'চ্ছ্ব', 'জ্জ্ব', 'ত্ত্ব', 'দ্দ্ব', 'দ্ভ্র', 'ন্ট্র', 'ন্ড্র', 'ন্ত্ব', 'ন্ত্য', 'ন্ত্র', 'ন্দ্ব', 'ন্দ্র', 'ন্ধ্য', 'ন্ধ্র', 'ম্প্র', 'ম্ভ্র', 'ষ্ক্র', 'ষ্ট্য', 'ষ্ট্র', 'ষ্ঠ্য', 'ষ্প্র', 'স্ক্র', 'স্ট্র', 'স্ত্ব', 'স্ত্য', 'স্ত্র', 'স্থ্য', 'স্প্র', 'স্প্ল', 'ল্ক্য' ) as $group ) {
		foreach ( $vowels as $vowel ) {
			$words[] = $group . $vowel;
			$words[] = 'র্' . $group . $vowel;
		}
	}
	echo implode( "\n", $words ), "\n";
	exit;
}

list( , , $words_file, $expected_file, $weight ) = $argv;

$words    = file( $words_file, FILE_IGNORE_NEW_LINES );
$expected = file( $expected_file, FILE_IGNORE_NEW_LINES );
if ( count( $words ) !== count( $expected ) ) {
	exit( "The lists differ in length.\n" );
}
$face   = new Face( TrueType::from_file( dirname( __DIR__, 3 ) . '/plugin/lib/text/fonts/NotoSansBengali-' . $weight . '.ttf' ) );
$shaper = Shaper::for_script( 'Bengali' );
$wrong  = array();
foreach ( $words as $n => $word ) {
	$pen  = 0;
	$want = array();
	foreach ( json_decode( $expected[ $n ], true ) as $glyph ) {
		$want[] = array( $glyph['g'], $pen + $glyph['dx'], $glyph['dy'] );
		$pen   += $glyph['ax'];
	}
	$run = Run::resolve( $shaper->shape( $face, Unicode::code_points( $word ), 0, false ), false );
	$got = array_map( static fn( array $glyph ): array => array_slice( $glyph, 0, 3 ), $run->glyphs );
	// Invisible glyphs of joiners do not matter.
	$seen = static fn( array $glyphs ): array => array_values( array_filter( $glyphs, static fn( array $glyph ): bool => strlen( $face->font->glyph_data( $glyph[0] ) ) > 0 ) );
	if ( $seen( $got ) !== $seen( $want ) || $run->width !== $pen ) {
		$wrong[ $word ] = json_encode( $got ) . ' instead of ' . json_encode( $want );
	}
}
printf( "%s: %d combinations, %d wrong\n", $weight, count( $words ), count( $wrong ) );
foreach ( array_slice( $wrong, 0, 60, true ) as $word => $reason ) {
	echo "WRONG $word $reason\n";
}
exit( $wrong ? 1 : 0 );
