/**
 * Draws every PNG of docs/brand from the SVG files in docs/brand/logo:
 * node tools/brand/draw-brand.mjs
 */
import { chromium } from '@playwright/test';
import { readFileSync } from 'node:fs';

const folder = 'docs/brand';
const read = ( name ) =>
	readFileSync( `${ folder }/logo/${ name }.svg`, 'utf8' );
const browser = await chromium.launch( { channel: 'chrome' } );
const page = await browser.newPage();

// The part is the width of the picture that the drawing fills.
const draw = async ( path, name, width, height, part, background ) => {
	await page.setViewportSize( { width, height } );
	await page.setContent(
		`<style>
			body { margin: 0; height: 100vh; display: flex; align-items: center; justify-content: center; background: ${ background }; }
			svg { display: block; width: ${ part * 100 }vw; }
		</style>${ read( name ) }`
	);
	await page.screenshot( {
		path: `${ folder }/${ path }.png`,
		omitBackground: background === 'transparent',
	} );
};
const red = '#b80000';

for ( const name of [
	'pressylo-logo',
	'pressylo-logo-on-dark',
	'pressylo-logo-white',
	'pressylo-logo-black',
] ) {
	await draw( `logo/${ name }`, name, 1754, 326, 1, 'transparent' );
}
await draw( 'logo/pressylo-icon-512x512', 'pressylo-icon', 512, 512, 1, red );

for ( const size of [ 128, 256 ] ) {
	await draw(
		`wordpress/icon-${ size }x${ size }`,
		'pressylo-icon',
		size,
		size,
		1,
		red
	);
}
for ( const [ width, height ] of [
	[ 772, 250 ],
	[ 1544, 500 ],
] ) {
	await draw(
		`wordpress/banner-${ width }x${ height }`,
		'pressylo-logo-white',
		width,
		height,
		0.62,
		red
	);
}

await draw( 'facebook/profile-720x720', 'pressylo-icon', 720, 720, 1, red );
// Phones cut the sides of the cover: only the middle 1120 px stay.
for ( const [ name, width, height, part ] of [
	[ 'cover-1702x630', 1702, 630, 0.5 ],
	[ 'link-1200x630', 1200, 630, 0.66 ],
	[ 'post-1080x1080', 1080, 1080, 0.72 ],
] ) {
	await draw(
		`facebook/${ name }`,
		'pressylo-logo-white',
		width,
		height,
		part,
		red
	);
}
await browser.close();
