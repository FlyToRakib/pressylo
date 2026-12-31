/**
 * Makes the files with Bangla words for WordPress from bn_BD.*.json, and
 * refuses missing texts and lost placeholders.
 *
 * node tools/translations/build-words.mjs [--check]
 */
import { existsSync, mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { dirname } from 'node:path';
import { findTexts, PRODUCTS } from './find-texts.mjs';

const LOCALE = 'bn_BD';
const PLURAL = 'nplurals=2; plural=(n != 1);';
const isCheck = process.argv.includes( '--check' );
const problems = [];

const findPlaces = ( text ) =>
	( text.match( /%(?:\d+\$)?[sdf]|%%|<\/?[a-zA-Z0-9]+|\{[a-z_]+\}/g ) ?? [] )
		.sort()
		.join( ' ' );

const quote = ( text ) =>
	`'${ text.replace( /\\/g, '\\\\' ).replace( /'/g, "\\'" ) }'`;

for ( const [ product, { files, folder } ] of Object.entries( PRODUCTS ) ) {
	const known = JSON.parse(
		readFileSync(
			new URL( `${ LOCALE }.${ product }.json`, import.meta.url ),
			'utf8'
		)
	);
	const php = {};
	const script = { '': { lang: LOCALE, 'plural-forms': PLURAL } };
	for ( const [ key, { text, many, isPhp, isScript } ] of findTexts(
		files
	) ) {
		const words = [ known[ key ] ?? [] ].flat();
		if ( words.length !== ( many ? 2 : 1 ) || words.some( ( w ) => ! w ) ) {
			problems.push( `${ product }: no translation of "${ text }"` );
			continue;
		}
		// "One comment" may leave out its number.
		const last = words.at( -1 );
		if ( findPlaces( last ) !== findPlaces( many || text ) ) {
			problems.push( `${ product }: other placeholders in "${ last }"` );
		}
		if ( isPhp ) {
			php[ key ] = words.join( '\0' );
		}
		if ( isScript ) {
			script[ key ] = words;
		}
	}
	if ( problems.length ) {
		continue;
	}
	const rows = Object.entries( php )
		.map(
			( [ key, words ] ) =>
				`\t\t${ write( key ) } => ${ write( words ) },\n`
		)
		.join( '' );
	save(
		// WordPress wants no name in the files of a theme.
		`${ folder }/${ product === 'pressylo' ? 'pressylo-' : '' }${ LOCALE }.l10n.php`,
		`<?php\n// Made by tools/translations/build-words.mjs.\nif ( ! defined( 'ABSPATH' ) ) {\n\texit;\n}\nreturn array(\n\t'domain'       => '${ product }',\n\t'plural-forms' => '${ PLURAL }',\n\t'language'     => '${ LOCALE }',\n\t'messages'     => array(\n${ rows }\t),\n);\n`
	);
	if ( Object.keys( script ).length > 1 ) {
		save(
			`${ folder }/${ product }-${ LOCALE }-newsroom.json`,
			JSON.stringify( {
				domain: 'messages',
				locale_data: { messages: script },
			} )
		);
	}
}

/**
 * Writes a file, or says that the one in the project is old.
 *
 * @param {string} path  Where.
 * @param {string} words What.
 */
function save( path, words ) {
	if ( ! isCheck ) {
		mkdirSync( dirname( path ), { recursive: true } );
		writeFileSync( path, words );
	} else if (
		! existsSync( path ) ||
		readFileSync( path, 'utf8' ) !== words
	) {
		problems.push(
			`${ path } is old. Start tools/translations/build-words.mjs`
		);
	}
}

/**
 * A text in PHP. The two marks between parts need double quotes.
 *
 * @param {string} text The text.
 */
function write( text ) {
	return quote( text )
		.replaceAll( '\0', `' . "\\0" . '` )
		.replaceAll( '\u0004', `' . "\\4" . '` );
}

process.stdout.write( problems.map( ( line ) => `${ line }\n` ).join( '' ) );
process.stdout.write( `${ problems.length } problems\n` );
process.exit( problems.length ? 1 : 0 );
