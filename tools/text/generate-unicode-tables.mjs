#!/usr/bin/env node

/**
 * Builds the text engine's Unicode tables (plugin/lib/text/data/*.php)
 * from the Unicode Character Database, version 15.1.
 *
 * Usage: node tools/text/generate-unicode-tables.mjs <dir-with-ucd-files>
 *
 * The UCD files are not kept in the repository: they are fetched from
 * https://www.unicode.org/Public/15.1.0/ucd/ when the tables are rebuilt.
 * Each table is a flat list of ranges [start, end, value, ...] sorted by
 * start, merged where neighbours share a value, read by binary search.
 */
import { readFileSync, writeFileSync, mkdirSync } from 'node:fs';
import { join, resolve } from 'node:path';

const src = process.argv[ 2 ];
if ( ! src ) {
	process.stderr.write(
		'Usage: node tools/text/generate-unicode-tables.mjs <ucd-dir>\n'
	);
	process.exit( 1 );
}
const out = resolve( 'plugin/lib/text/data' );
mkdirSync( out, { recursive: true } );

/**
 * Reads "a..b ; value" lines of a UCD file.
 *
 * @param {string} file  File name.
 * @param {number} field Which field holds the value (after the code points).
 * @return {Array<[number, number, string]>} Ranges.
 */
function read( file, field = 1 ) {
	const ranges = [];
	for ( const raw of readFileSync( join( src, file ), 'utf8' ).split(
		'\n'
	) ) {
		const line = raw.split( '#' )[ 0 ].trim();
		if ( ! line ) {
			continue;
		}
		const parts = line.split( ';' ).map( ( p ) => p.trim() );
		const [ a, b ] = parts[ 0 ].split( '..' );
		ranges.push( [
			parseInt( a, 16 ),
			parseInt( b ?? a, 16 ),
			parts[ field ],
		] );
	}
	return ranges;
}

/**
 * Sorts, merges neighbours with one value, and maps values to indexes.
 *
 * @param {Array<[number, number, string]>} ranges Ranges.
 * @param {string[]}                        names  Value names (index = stored value).
 * @return {number[]} Flat [start, end, index, ...].
 */
function pack( ranges, names ) {
	const sorted = ranges
		.filter( ( r ) => names.includes( r[ 2 ] ) )
		.sort( ( x, y ) => x[ 0 ] - y[ 0 ] );
	const flat = [];
	for ( const [ a, b, v ] of sorted ) {
		const index = names.indexOf( v );
		const n = flat.length;
		if ( n && flat[ n - 1 ] === index && flat[ n - 2 ] === a - 1 ) {
			flat[ n - 2 ] = b;
		} else {
			flat.push( a, b, index );
		}
	}
	return flat;
}

/**
 * Writes a table as a PHP file returning its names and ranges.
 *
 * @param {string}   name   File name (no extension).
 * @param {string}   about  What it is.
 * @param {string[]} names  Value names.
 * @param {number[]} ranges Flat ranges.
 */
function emit( name, about, names, ranges ) {
	const rows = [];
	for ( let i = 0; i < ranges.length; i += 24 ) {
		rows.push( '\t\t' + ranges.slice( i, i + 24 ).join( ', ' ) + ',' );
	}
	const php = `<?php
/**
 * ${ about }
 *
 * Generated from the Unicode Character Database 15.1 by
 * tools/text/generate-unicode-tables.mjs. Do not edit by hand.
 *
 * @package Pressylo\\Text
 */

// phpcs:ignoreFile -- Generated data.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'names'  => array( ${ names.map( ( n ) => `'${ n }'` ).join( ', ' ) } ),
	'ranges' => array(
${ rows.join( '\n' ) }
	),
);
`;
	writeFileSync( join( out, `${ name }.php` ), php );
	process.stdout.write( `${ name }: ${ ranges.length / 3 } ranges\n` );
}

// Bidi classes (UAX #9). Unlisted code points default by block in the UCD;
// the engine treats anything unlisted as L, which DerivedBidiClass already
// expands (it lists every assigned and the default-R/AL/ET blocks).
const bidiNames = [
	'L',
	'R',
	'AL',
	'EN',
	'ES',
	'ET',
	'AN',
	'CS',
	'NSM',
	'BN',
	'B',
	'S',
	'WS',
	'ON',
	'LRE',
	'LRO',
	'RLE',
	'RLO',
	'PDF',
	'LRI',
	'RLI',
	'FSI',
	'PDI',
];
emit(
	'bidi',
	'Bidi_Class of every code point (UAX #9); unlisted is L.',
	bidiNames,
	pack( read( 'DerivedBidiClass.txt' ), bidiNames )
);

// Scripts: only those the engine has to tell apart, the rest as "Zyyy"
// (Common) is not right — any other script is kept by its own name.
const scripts = read( 'Scripts.txt' );
const scriptNames = [ ...new Set( scripts.map( ( r ) => r[ 2 ] ) ) ].sort();
emit(
	'scripts',
	'Script of every code point (UAX #24); unlisted is Unknown.',
	scriptNames,
	pack( scripts, scriptNames )
);

// General categories the engine reads: marks (for shaping and clusters),
// format characters (joining), separators and controls.
const gc = read( 'DerivedGeneralCategory.txt' );
const gcNames = [
	'Mn',
	'Mc',
	'Me',
	'Cf',
	'Zs',
	'Zl',
	'Zp',
	'Cc',
	'Nd',
	'Pd',
	'Ps',
	'Pe',
	'Pi',
	'Pf',
	'Po',
];
emit(
	'categories',
	'General_Category, for the categories the engine reads; unlisted is other.',
	gcNames,
	pack( gc, gcNames )
);

// Arabic joining (ArabicShaping.txt), with the default "T" for every
// unlisted Mn, Me and Cf (Unicode §9.2).
const joining = read( 'ArabicShaping.txt', 2 );
const listed = new Set();
for ( const [ a, b ] of joining ) {
	for ( let c = a; c <= b; c++ ) {
		listed.add( c );
	}
}
for ( const [ a, b, v ] of gc ) {
	if ( v === 'Mn' || v === 'Me' || v === 'Cf' ) {
		for ( let c = a; c <= b; c++ ) {
			if ( ! listed.has( c ) ) {
				joining.push( [ c, c, 'T' ] );
			}
		}
	}
}
const joinNames = [ 'U', 'R', 'L', 'D', 'C', 'T' ];
emit(
	'joining',
	'Joining_Type (ArabicShaping.txt, with T for unlisted Mn, Me, Cf); unlisted is U.',
	joinNames,
	pack( joining, joinNames )
);

// Indic categories (for the Indic shaper).
const syllabic = read( 'IndicSyllabicCategory.txt' );
const sylNames = [ ...new Set( syllabic.map( ( r ) => r[ 2 ] ) ) ].sort();
emit(
	'indic_syllabic',
	'Indic_Syllabic_Category; unlisted is Other.',
	sylNames,
	pack( syllabic, sylNames )
);
const positional = read( 'IndicPositionalCategory.txt' );
const posNames = [ ...new Set( positional.map( ( r ) => r[ 2 ] ) ) ].sort();
emit(
	'indic_positional',
	'Indic_Positional_Category; unlisted is NA.',
	posNames,
	pack( positional, posNames )
);

// Mirroring pairs (Bidi_Mirroring_Glyph) as [code, mirror, 0, ...] ranges
// of one each, and paired brackets with their type.
const mirror = read( 'BidiMirroring.txt' ).map( ( [ a, , v ] ) => [ a, a, v ] );
const mirrorFlat = [];
for ( const [ a, , v ] of mirror.sort( ( x, y ) => x[ 0 ] - y[ 0 ] ) ) {
	mirrorFlat.push( a, parseInt( v, 16 ) );
}
emitPairs( 'mirror', 'Bidi_Mirroring_Glyph: [code, mirror, ...].', mirrorFlat );
const brackets = [];
for ( const raw of readFileSync(
	join( src, 'BidiBrackets.txt' ),
	'utf8'
).split( '\n' ) ) {
	const line = raw.split( '#' )[ 0 ].trim();
	if ( line ) {
		const [ a, pair, type ] = line.split( ';' ).map( ( p ) => p.trim() );
		brackets.push(
			parseInt( a, 16 ),
			parseInt( pair, 16 ),
			'o' === type ? 1 : 2
		);
	}
}
emitPairs(
	'brackets',
	'Bidi_Paired_Bracket and type (1 open, 2 close): [code, pair, type, ...].',
	brackets
);

// Line breaking classes (UAX #14).
const lb = read( 'LineBreak.txt' );
const lbNames = [ ...new Set( lb.map( ( r ) => r[ 2 ] ) ) ].sort();
emit(
	'linebreak',
	'Line_Break class (UAX #14); unlisted is XX.',
	lbNames,
	pack( lb, lbNames )
);

// What line breaking also reads (LB30, LB30b): East Asian wide, full and
// half width, and unassigned Extended_Pictographic code points.
const eawNames = [ 'F', 'W', 'H' ];
emit(
	'east_asian',
	'East_Asian_Width F, W and H; unlisted is anything else.',
	eawNames,
	pack( read( 'EastAsianWidth.txt' ), eawNames )
);
const unassigned = gc.filter( ( r ) => r[ 2 ] === 'Cn' );
const pictographic = [];
for ( const [ a, b, v ] of read( 'emoji-data.txt' ) ) {
	if ( v !== 'Extended_Pictographic' ) {
		continue;
	}
	for ( const [ c, d ] of unassigned ) {
		if ( c <= b && d >= a ) {
			pictographic.push( [ Math.max( a, c ), Math.min( b, d ), 'P' ] );
		}
	}
}
emit(
	'pictographic',
	'Extended_Pictographic code points that are unassigned (LB30b).',
	[ 'P' ],
	pack( pictographic, [ 'P' ] )
);

/**
 * Writes a flat list of integers.
 *
 * @param {string}   name  File name.
 * @param {string}   about What it is.
 * @param {number[]} flat  Values.
 */
function emitPairs( name, about, flat ) {
	const rows = [];
	for ( let i = 0; i < flat.length; i += 24 ) {
		rows.push( '\t' + flat.slice( i, i + 24 ).join( ', ' ) + ',' );
	}
	writeFileSync(
		join( out, `${ name }.php` ),
		`<?php
/**
 * ${ about }
 *
 * Generated from the Unicode Character Database 15.1 by
 * tools/text/generate-unicode-tables.mjs. Do not edit by hand.
 *
 * @package Pressylo\\Text
 */

// phpcs:ignoreFile -- Generated data.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
${ rows.join( '\n' ) }
);
`
	);
	process.stdout.write( `${ name }: ${ flat.length } values\n` );
}
