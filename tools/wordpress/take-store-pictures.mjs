/**
 * Takes the pictures of the Newsroom that the readme of the plugin names.
 * Icon and banner come from tools/brand/draw-brand.mjs. After a look, they go to
 * tools/release/wordpress-org: take-store-pictures.mjs {article} {folder}
 */
import { chromium } from '@playwright/test';

const [ , , article, folder ] = process.argv;
const address = 'http://127.0.0.1:8080';
const browser = await chromium.launch( { channel: 'chrome' } );
const page = await browser.newPage( {
	viewport: { width: 1440, height: 900 },
	locale: 'en-US',
} );
const take = ( name ) =>
	page.screenshot( {
		path: `${ folder }/${ name }.png`,
		animations: 'disabled',
	} );

await page.goto( `${ address }/newsroom/login` );
await page.getByLabel( 'Email or username' ).fill( 'anna' );
await page
	.getByLabel( 'Password', { exact: true } )
	.fill( process.env.PRESSYLO_TEST_PASSWORD );
await page.getByRole( 'button', { name: 'Sign in', exact: true } ).click();
await page.getByRole( 'button', { name: 'Skip' } ).click();
await page.waitForLoadState( 'networkidle' );
await page.waitForTimeout( 1000 );
for ( const [ number, path ] of [
	'/newsroom/',
	`/newsroom/articles/${ article }`,
	'/newsroom/articles/board',
	'/newsroom/front-page',
].entries() ) {
	await page.goto( address + path, { waitUntil: 'networkidle' } );
	await page.waitForTimeout( 1500 );
	await take( `screenshot-${ number + 1 }` );
}
await browser.close();
