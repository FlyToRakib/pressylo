/**
 * Compares the size of the built files with the limits of the plan. A screen
 * that grows too large stops the check.
 *
 * node check-weight.mjs
 */
import { appendFileSync, globSync, readFileSync } from 'node:fs';
import { basename } from 'node:path';
import { gzipSync } from 'node:zlib';

const KILOBYTE = 1024;
const getSize = ( files ) =>
	files.reduce(
		( sum, file ) =>
			sum + gzipSync( readFileSync( file ), { level: 9 } ).length,
		0
	);
const BUILD = 'plugin/build';
// Pages of their own, not screens of the Newsroom.
const STARTS = [ 'app.js', 'sign-in.js', 'reader-security.js', 'blocks.js' ];
// What an article needs with ads, counting, saved articles and forms.
const ON_ARTICLES = [ 'ads', 'visit', 'reader', 'forms' ].map(
	( name ) => `plugin/assets/${ name }.js`
);

const parts = [
	[ 'Newsroom, first file', [ `${ BUILD }/app.js` ], 120 ],
	[ 'Sign-in page', [ `${ BUILD }/sign-in.js` ], 40 ],
	[ 'Security of readers', [ `${ BUILD }/reader-security.js` ], 75 ],
	...globSync( `${ BUILD }/*.js` )
		.filter( ( file ) => ! STARTS.includes( basename( file ) ) )
		.map( ( file ) => [ `Screen ${ basename( file ) }`, [ file ], 60 ] ),
	[ 'Plugin on an article', ON_ARTICLES, 12 ],
	[
		'Styles of the theme',
		globSync( 'theme/assets/css/*.css' ).filter(
			( file ) => ! /editor|epaper/.test( file )
		),
		30,
	],
	[
		'Scripts of the theme',
		globSync( 'theme/assets/js/*.js' ).filter(
			( file ) => ! file.includes( 'epaper' )
		),
		15,
	],
].map( ( [ name, files, limit ] ) => ( {
	name,
	limit,
	size: getSize( files ) / KILOBYTE,
} ) );

const tooLarge = parts.filter( ( { size, limit } ) => size > limit );
const lines = [
	'| Part | Compressed | Limit | |',
	'|---|---|---|---|',
	...parts
		.sort( ( a, b ) => b.size / b.limit - a.size / a.limit )
		.filter( ( part, place ) => place < 15 || tooLarge.includes( part ) )
		.map(
			( { name, size, limit } ) =>
				`| ${ name } | ${ size.toFixed( 1 ) } KB | ${ limit } KB | ${ size > limit ? '**too large**' : 'ok' } |`
		),
];
process.stdout.write( `${ lines.join( '\n' ) }\n` );
if ( process.env.GITHUB_STEP_SUMMARY ) {
	appendFileSync(
		process.env.GITHUB_STEP_SUMMARY,
		`${ lines.join( '\n' ) }\n`
	);
}
process.exit( tooLarge.length ? 1 : 0 );
