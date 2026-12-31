/**
 * Measures the kinds of pages with Lighthouse, five times each. The middle
 * value counts. A value below the plan stops the release.
 *
 * node measure-speed.mjs <addresses.json> <folder for reports>
 */
import { chromium } from '@playwright/test';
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
const LEFT_OUT = { search: [ 'seo' ], sign_in: [ 'seo' ] };
const NAMES = [
	'front',
	'section',
	'article',
	'live',
	'search',
	'author',
	'sign_in',
];
// Google calls more than this no longer good.
const MOST = {
	'largest-contentful-paint': 2500,
	'cumulative-layout-shift': 0.1,
};
const MOST_REACTION = 200;

const all = JSON.parse( readFileSync( addresses ) );
all.sign_in = new URL( '/newsroom/login', all.front ).href;
mkdirSync( folder, { recursive: true } );
const lines = [
	'| Page | Device | Performance | Accessibility | Best practices | SEO | Largest content | Shift | Blocked |',
	'|---|---|---|---|---|---|---|---|---|',
];
const problems = [];

const measure = ( name, device, run, more = [], tries = 3 ) => {
	const file = `${ folder }/${ name }-${ device }-${ run }.json`;
	try {
		execFileSync(
			'npx',
			[
				'lighthouse',
				all[ name ],
				'--quiet',
				'--output=json',
				`--output-path=${ file }`,
				`--chrome-flags=${ [ '--headless=new', '--no-sandbox', ...more ].join( ' ' ) }`,
				...( device === 'computer' ? [ '--preset=desktop' ] : [] ),
			],
			{ stdio: 'inherit' }
		);
	} catch ( error ) {
		// Now and then the tool loses its browser. A bad score is no error.
		if ( tries === 1 ) {
			throw error;
		}
		return measure( name, device, run, more, tries - 1 );
	}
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
		for ( const [ audit, most ] of Object.entries( MOST ) ) {
			if ( read( audit ) > most ) {
				problems.push(
					`${ name }, ${ device }: ${ audit } ${ read( audit ) }, limit ${ most }`
				);
			}
		}
		lines.push(
			`| ${ name } | ${ device } | ${ scores.join( ' | ' ) } | ${ Math.round( read( 'largest-contentful-paint' ) ) } ms | ${ read( 'cumulative-layout-shift' ).toFixed( 3 ) } | ${ Math.round( read( 'total-blocking-time' ) ) } ms |`
		);
	}
}

// Dark colors change neither size nor scripts, so one look for people is enough.
lines.push( '', '| Page | Dark, accessibility |', '|---|---|' );
for ( const name of NAMES ) {
	const { categories, audits } = measure( name, 'phone', 'dark', [
		'--blink-settings=preferredColorScheme=0',
	] );
	const score = Math.round( categories.accessibility.score * 100 );
	lines.push( `| ${ name } | ${ score } |` );
	if ( score < 100 ) {
		problems.push(
			`${ name }, dark: accessibility ${ score }. ${ categoriesOf( { categories, audits }, 'accessibility' ) }`
		);
	}
}

/**
 * The slowest reaction to a tap or a key on a slow phone, as INP counts it.
 *
 * @param {import('@playwright/test').Browser} browser Chrome.
 * @param {string}                             address Page.
 * @param {(page: Object) => Promise<void>}    act     What the reader does.
 */
async function measureReaction( browser, address, act ) {
	const page = await browser.newPage( {
		viewport: { width: 390, height: 844 },
		hasTouch: true,
	} );
	await page.addInitScript( () => {
		window.reactions = [];
		new window.PerformanceObserver( ( list ) => {
			for ( const { duration, interactionId } of list.getEntries() ) {
				if ( interactionId ) {
					window.reactions.push( duration );
				}
			}
		} ).observe( { type: 'event', durationThreshold: 16, buffered: true } );
	} );
	const session = await page.context().newCDPSession( page );
	await session.send( 'Emulation.setCPUThrottlingRate', { rate: 4 } );
	await page.goto( address );
	await act( page );
	await page.waitForTimeout( 500 );
	const slowest = await page.evaluate( () =>
		Math.max( 0, ...window.reactions )
	);
	await page.close();
	return slowest;
}
const browser = await chromium.launch( { channel: 'chrome' } );
const ACTS = {
	'Menu opens': [
		'front',
		( page ) =>
			page.getByRole( 'button', { name: 'All sections' } ).click(),
	],
	'Light or dark': [
		'article',
		( page ) =>
			page.getByRole( 'button', { name: 'Light or dark' } ).click(),
	],
	'Search opens': [
		'section',
		( page ) =>
			page.getByRole( 'link', { name: 'Search' } ).first().click(),
	],
	'Typing in the sign-in': [
		'sign_in',
		( page ) =>
			page.getByLabel( 'Email or username' ).pressSequentially( 'anna' ),
	],
};
lines.push( '', '| Reaction | Middle | Limit |', '|---|---|---|' );
for ( const [ what, [ name, act ] ] of Object.entries( ACTS ) ) {
	const times = [];
	for ( let run = 0; run < RUNS; run++ ) {
		times.push( await measureReaction( browser, all[ name ], act ) );
	}
	const middle = getMiddle( times );
	lines.push( `| ${ what } | ${ middle } ms | ${ MOST_REACTION } ms |` );
	if ( middle > MOST_REACTION ) {
		problems.push( `${ what }: ${ middle } ms, limit ${ MOST_REACTION }` );
	}
}
await browser.close();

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
