/**
 * Takes the five pictures that the readme of the plugin names, and draws icon
 * and banner for WordPress.org. After a look, they go to
 * tools/release/wordpress-org: take-store-pictures.mjs {article} {folder}
 */
import { chromium } from '@playwright/test';
import { readFileSync } from 'node:fs';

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
for ( const [ number, path ] of [
	'/newsroom/',
	`/newsroom/articles/${ article }`,
	'/newsroom/articles/board',
	'/newsroom/front-page',
	'/',
].entries() ) {
	if ( path === '/' ) {
		// As a reader, without the bar of WordPress.
		await page.context().clearCookies();
	}
	await page.goto( address + path, { waitUntil: 'networkidle' } );
	await page.waitForTimeout( 1500 );
	await take( `screenshot-${ number + 1 }` );
}

// The sign of the menu in WordPress, in our color.
const color = readFileSync( 'design/tokens.css', 'utf8' ).match(
	/--accent:\s*([^;]+);/
)[ 1 ];
const sign = readFileSync( 'plugin/src/Platform/Admin/AdminMenu.php', 'utf8' )
	.match( /<svg.*<\/svg>/ )[ 0 ]
	.replace( /fill="#[0-9a-f]+"/, 'fill="white"' );
const draw = async ( name, width, height, inside ) => {
	await page.setViewportSize( { width, height } );
	await page.setContent(
		`<style>
			body { margin: 0; height: 100vh; display: flex; align-items: center; justify-content: center; background: ${ color }; color: white; font-family: Inter, Arial, sans-serif; }
			svg { height: 62vh; }
			.banner svg { height: 38vh; }
			.banner { display: flex; align-items: center; gap: 7vh; }
			b { display: block; font: 700 25vh/1.05 "Noto Serif", Georgia, serif; }
			span { font-size: 8.5vh; }
		</style>${ inside }`
	);
	await take( name );
};
await draw( 'icon-128x128', 128, 128, sign );
await draw( 'icon-256x256', 256, 256, sign );
const banner = `<div class="banner">${ sign }<div><b>Pressylo</b><span>Everything a newspaper needs</span></div></div>`;
await draw( 'banner-772x250', 772, 250, banner );
await draw( 'banner-1544x500', 1544, 500, banner );
await browser.close();
