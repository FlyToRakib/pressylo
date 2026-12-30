/**
 * Proof P4: ads are chosen in the browser, so a page from a cache still shows
 * them in turn, counts them, and stops at once.
 *
 * Usage: node test.mjs <address of the website>
 */
import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { chromium } from 'playwright-core';

const SITE = process.argv[ 2 ];
const VIEWS = 200;
const PEOPLE = 4;
/** 150 of 200 are expected. Less than one honest run in 1,000 is outside. */
const RANGE = [ 129, 171 ];
const campaigns = JSON.parse( readFileSync( 'campaigns.json', 'utf8' ) );
const wp = ( ...words ) =>
	execFileSync( 'wp', [ '--path=site', ...words ], { encoding: 'utf8' } );

const results = [];
let hasFailed = false;
const report = ( what, isRight, note ) => {
	results.push(
		`| ${ what } | ${ isRight ? 'ok' : '**wrong**' } | ${ note } |`
	);
	hasFailed ||= ! isRight;
};

/** Like a reader. Programs are not counted. */
const userAgent =
	'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36';
// For the whole browser: a message sent while leaving a page does not know the
// name that was chosen for a single page.
const browser = await chromium.launch( {
	args: [ `--user-agent=${ userAgent }` ],
} );

/** What the website said to the messages of the browsers. */
const answers = [];

async function look( page ) {
	await page.goto( SITE );
	const ad = page.locator( '[data-slot="header_top"].is-filled' );
	const shown = await ad
		.locator( '.pressylo-ad-headline' )
		.textContent( { timeout: 10_000 } );
	const number = await page.locator( '#page-number' ).textContent();
	return { shown, number };
}

async function lookOften( times ) {
	const seen = await Promise.all(
		Array.from( { length: PEOPLE }, async () => {
			const context = await browser.newContext( { userAgent } );
			const page = await context.newPage();
			context.on( 'response', ( answer ) => {
				if ( answer.request().method() === 'POST' ) {
					answers.push( answer.status() );
				}
			} );
			const views = [];
			for ( let turn = 0; turn < times / PEOPLE; turn++ ) {
				views.push( await look( page ) );
			}
			// Leaving the page sends its message.
			await page.goto( 'about:blank' );
			await page.waitForTimeout( 500 );
			await context.close();
			return views;
		} )
	);
	return seen.flat();
}

const readNumbers = () =>
	JSON.parse( wp( 'eval-file', 'tools/proofs/ads/numbers.php' ) );

// The first readers fill the cache.
for ( let turn = 0; turn < 3; turn++ ) {
	await fetch( SITE, { headers: { 'user-agent': userAgent } } );
}
const views = await lookOften( VIEWS );
const pages = new Set( views.map( ( { number } ) => number ) );
report(
	'Pages come from the cache',
	pages.size <= VIEWS / 20,
	`${ VIEWS } views, ${ pages.size } pages made`
);
const heavy = views.filter( ( { shown } ) => shown === 'heavy' ).length;
report(
	'Ads take turns by weight, 3 to 1',
	heavy >= RANGE[ 0 ] && heavy <= RANGE[ 1 ],
	`${ heavy } to ${ VIEWS - heavy }`
);
const numbers = readNumbers();
const counted = Number( numbers.loaded );
report(
	'Every ad is counted',
	counted === VIEWS,
	`${ counted } of ${ VIEWS }, ${ answers.length } messages sent (${ [ ...new Set( answers ) ] }), ${ numbers.messages } kept`
);

const context = await browser.newContext( { userAgent } );
const page = await context.newPage();
await look( page );
await page.waitForTimeout( 1500 );
await context.route( 'https://example.com/**', ( route ) =>
	route.fulfill( { body: 'ok' } )
);
const popup = context.waitForEvent( 'page' );
await page.locator( '[data-slot="header_top"] a' ).click();
await popup;
await page.waitForTimeout( 500 );
await context.close();
const { clicks, viewable } = readNumbers();
report(
	'A view of one second and a click are counted',
	Number( clicks ) === 1 && Number( viewable ) >= 1,
	`${ clicks } click, ${ viewable } views`
);

wp(
	'pressylo',
	'run-action',
	'advertising.pause_campaign',
	'--user=1',
	`--input=${ JSON.stringify( campaigns.heavy ) }`
);
const later = await lookOften( 20 );
const wrong = later.filter( ( { shown } ) => shown === 'heavy' ).length;
report( 'A paused campaign stops at once', wrong === 0, `${ wrong } of 20` );

const newsroom = await fetch( `${ SITE }/newsroom/login` );
const rule = newsroom.headers.get( 'cache-control' ) ?? '';
report(
	'The Newsroom is never kept',
	// LiteSpeed's server writes its own words for "private".
	/no-store|private.*no-cache/.test( rule ) &&
		! /hit/i.test( newsroom.headers.get( 'x-litespeed-cache' ) ?? '' ),
	rule
);
await browser.close();

console.log( '| What | Result | Note |\n|---|---|---|' );
console.log( results.join( '\n' ) );
process.exitCode = hasFailed ? 1 : 0;
