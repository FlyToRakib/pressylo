import AxeBuilder from '@axe-core/playwright';
import { expect } from '@playwright/test';
import { createHmac } from 'node:crypto';

export const NEWSROOM = '/newsroom';
/** A browser in which nobody has signed in. */
export const NOBODY = { cookies: [], origins: [] };

export const PASSWORD = process.env.PRESSYLO_TEST_PASSWORD;

/**
 * The code that an authenticator app shows (RFC 6238).
 *
 * @param {string} secret Key in base 32.
 * @param {number} later  How many codes later.
 */
export function createCode( secret, later = 0 ) {
	const letters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
	const bits = [ ...secret.replace( /\s/g, '' ) ]
		.map( ( letter ) =>
			letters.indexOf( letter ).toString( 2 ).padStart( 5, '0' )
		)
		.join( '' );
	const key = Buffer.from(
		bits.match( /.{8}/g ).map( ( byte ) => parseInt( byte, 2 ) )
	);
	const counter = Buffer.alloc( 8 );
	counter.writeBigUInt64BE(
		BigInt( Math.floor( Date.now() / 30_000 ) + later )
	);
	const hash = createHmac( 'sha1', key ).update( counter ).digest();
	const place = hash.at( -1 ) % 16;
	const number = hash.readUInt32BE( place ) % 2 ** 31;
	return String( number % 1_000_000 ).padStart( 6, '0' );
}

/**
 * Remembers everything that the browser complains about, and every request that
 * the server refused.
 *
 * @param {import('@playwright/test').Page} page Page.
 */
export function watchProblems( page ) {
	const problems = [];
	page.on( 'pageerror', ( error ) => problems.push( error.message ) );
	page.on( 'console', ( message ) => {
		// Refused requests come with their address below.
		if (
			message.type() === 'error' &&
			! message.text().startsWith( 'Failed to load resource' ) &&
			// Firefox tells of a font that was not needed any more, because the page was left.
			! message.text().includes( 'status=2152398850' ) &&
			// The program that drives Firefox reports errors of its own, e.g. when a page was left.
			! message.location().url.startsWith( 'chrome://juggler/' ) &&
			// Safari does not know this setting for Android and says so.
			! message.text().includes( '"interactive-widget"' ) &&
			// The preview of an email refuses scripts, also those of this test.
			! message.text().includes( "in 'about:srcdoc'" )
		) {
			problems.push(
				`${ message.text() } ${ message.location().url }:${ message.location().lineNumber }`
			);
		}
	} );
	page.on( 'response', async ( response ) => {
		if ( response.status() < 400 ) {
			return;
		}
		const answer = await response.text().catch( () => '' );
		// The app asks for the password again, as it should.
		if ( ! answer.includes( '"step_up_required"' ) ) {
			problems.push(
				`${ response.status() } ${ response.url() } ${ answer.slice( 0, 200 ) }`
			);
		}
	} );
	return problems;
}

/**
 * Checks what a machine can check of WCAG 2.2 AA, and that nothing is wider
 * than the screen.
 *
 * @param {import('@playwright/test').Page} page Page.
 */
export async function checkAccess( page ) {
	const { violations } = await new AxeBuilder( { page } )
		.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
		// WordPress makes the blocks of the text itself.
		.exclude( [ 'iframe[name="editor-canvas"]', '.is-root-container' ] )
		.analyze();
	expect
		.soft(
			violations.flatMap( ( { id, nodes } ) =>
				nodes.map(
					( { html, any } ) =>
						`${ id }: ${ html.slice( 0, 160 ) } ${ any[ 0 ]?.message ?? '' }`
				)
			)
		)
		.toEqual( [] );
	const tooWide = await page.evaluate(
		() =>
			document.documentElement.scrollWidth -
			document.documentElement.clientWidth
	);
	expect.soft( tooWide, 'wider than the screen' ).toBeLessThanOrEqual( 0 );
}

/**
 * Keeps a picture of the whole page.
 *
 * @param {import('@playwright/test').Page} page Page.
 * @param {string}                          name Name of the file.
 */
export const takePicture = async ( page, name ) =>
	page.screenshot( {
		path: `test-results/screens/${ process.env.PRESSYLO_PICTURES ?? '' }${ name }.png`,
		// Firefox cannot take a higher picture.
		fullPage: await page.evaluate(
			() =>
				document.documentElement.scrollHeight *
					window.devicePixelRatio <
				32_000
		),
		animations: 'disabled',
	} );

/**
 * Waits until nothing is loaded any more. Firefox sometimes never says so, and
 * what must be on the page is checked afterwards anyway.
 *
 * @param {import('@playwright/test').Page} page Page.
 */
export const waitUntilQuiet = ( page ) =>
	page
		.waitForLoadState( 'networkidle', { timeout: 15_000 } )
		.catch( () => {} );
