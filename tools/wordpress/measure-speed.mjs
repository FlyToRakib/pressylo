/**
 * Measures the kinds of pages with Lighthouse, five times each. The middle
 * value counts. A value below the plan stops the release.
 *
 * node measure-speed.mjs <addresses.json> <folder for reports>
 */
import { execFileSync } from 'node:child_process';
import { appendFileSync, mkdirSync, readFileSync } from 'node:fs';

const [ addresses, folder ] = process.argv.slice( 2 );
const RUNS = 5;
const LEAST = {
	phone: {
		performance: 90,
		accessibility: 100,
		'best-practices': 95,
		seo: 100,
	},
	computer: {
		performance: 95,
		accessibility: 100,
		'best-practices': 95,
		seo: 100,
	},
};
// Search results are hidden from search engines on purpose.
const LEFT_OUT = { search: [ 'seo' ] };
const NAMES = [ 'front', 'section', 'article', 'live', 'search', 'author' ];

const all = JSON.parse( readFileSync( addresses ) );
mkdirSync( folder, { recursive: true } );
const lines = [
	'| Page | Device | Performance | Accessibility | Best practices | SEO | Largest content | Shift | Blocked |',
	'|---|---|---|---|---|---|---|---|---|',
];
const problems = [];

const measure = ( name, device, run ) => {
	const file = `${ folder }/${ name }-${ device }-${ run }.json`;
	execFileSync(
		'npx',
		[
			'lighthouse',
			all[ name ],
			'--quiet',
			'--output=json',
			`--output-path=${ file }`,
			'--chrome-flags=--headless=new --no-sandbox',
			...( device === 'computer' ? [ '--preset=desktop' ] : [] ),
		],
		{ stdio: 'inherit' }
	);
	return JSON.parse( readFileSync( file ) );
};
const getMiddle = ( values ) =>
	[ ...values ].sort( ( a, b ) => a - b )[ Math.floor( values.length / 2 ) ];

for ( const name of NAMES ) {
	if ( ! all[ name ] ) {
		problems.push( `There is no page "${ name }".` );
		continue;
	}
	// The first visitor fills the cache.
	await fetch( all[ name ] );
	for ( const [ device, least ] of Object.entries( LEAST ) ) {
		const results = [];
		for ( let run = 1; run <= RUNS; run++ ) {
			results.push( measure( name, device, run ) );
		}
		const scores = Object.entries( least ).map(
			( [ category, lowest ] ) => {
				if ( LEFT_OUT[ name ]?.includes( category ) ) {
					return '–';
				}
				const score = Math.round(
					getMiddle(
						results.map(
							( { categories } ) =>
								categories[ category ].score * 100
						)
					)
				);
				if ( score < lowest ) {
					const failed = categoriesOf( results[ 0 ], category );
					problems.push(
						`${ name }, ${ device }: ${ category } ${ score }, needed ${ lowest }. ${ failed }`
					);
				}
				return score;
			}
		);
		const read = ( audit ) =>
			getMiddle(
				results.map( ( { audits } ) => audits[ audit ].numericValue )
			);
		lines.push(
			`| ${ name } | ${ device } | ${ scores.join( ' | ' ) } | ${ Math.round( read( 'largest-contentful-paint' ) ) } ms | ${ read( 'cumulative-layout-shift' ).toFixed( 3 ) } | ${ Math.round( read( 'total-blocking-time' ) ) } ms |`
		);
	}
}

function categoriesOf( { categories, audits }, category ) {
	return categories[ category ].auditRefs
		.filter(
			( { id, weight } ) =>
				weight > 0 &&
				audits[ id ].score !== null &&
				audits[ id ].score < 0.9
		)
		.map( ( { id } ) => id )
		.join( ', ' );
}

process.stdout.write( `${ lines.join( '\n' ) }\n` );
if ( process.env.GITHUB_STEP_SUMMARY ) {
	appendFileSync(
		process.env.GITHUB_STEP_SUMMARY,
		`${ lines.join( '\n' ) }\n`
	);
}
if ( problems.length ) {
	process.stdout.write( `\n${ problems.join( '\n' ) }\n` );
	process.exit( 1 );
}
