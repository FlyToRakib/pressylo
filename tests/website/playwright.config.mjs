/**
 * Browser tests of the website that readers see. They run on GitHub against a
 * fresh WordPress, see tools/wordpress/check-website.sh.
 */
import { defineConfig, devices } from '@playwright/test';

// Chrome, or "firefox" and "webkit" (Safari) before a release.
const browserName = process.env.PRESSYLO_BROWSER || 'chromium';
const phone = {
	viewport: { width: 390, height: 844 },
	hasTouch: true,
	// Firefox cannot pretend to be a phone.
	isMobile: browserName !== 'firefox',
	deviceScaleFactor: 2,
	// Safari on a phone is an iPhone, and the website explains push to it.
	...( browserName === 'webkit' && {
		userAgent: devices[ 'iPhone 15' ].userAgent,
	} ),
};
const all = [
	{ name: 'light', use: { viewport: { width: 1440, height: 900 } } },
	{ name: 'phone', use: phone },
	{
		name: 'dark',
		use: { viewport: { width: 1440, height: 900 }, colorScheme: 'dark' },
	},
	{ name: 'tablet', use: { viewport: { width: 820, height: 1180 } } },
	{
		name: 'small',
		use: { ...phone, viewport: { width: 320, height: 640 } },
	},
];

export default defineConfig( {
	testDir: '.',
	timeout: 60_000,
	fullyParallel: true,
	workers: 3,
	reporter: 'list',
	use: {
		browserName,
		baseURL: 'http://127.0.0.1:8080',
		screenshot: 'only-on-failure',
	},
	// Ads have other sizes on each kind of device.
	projects: [ 'both', 'ads' ].includes( process.env.PRESSYLO_STATE )
		? all
		: all.slice( 0, 2 ),
} );
