/**
 * Browser tests of the Newsroom. They run on GitHub against a fresh WordPress,
 * see tools/wordpress/check-newsroom.sh.
 */
import { defineConfig } from '@playwright/test';
import { NOBODY } from './tools.mjs';

const STATE = 'test-results/owner.json';
const computer = { viewport: { width: 1440, height: 900 } };
// Chrome, or "firefox" and "webkit" (Safari) before a release.
const browserName = process.env.PRESSYLO_BROWSER || 'chromium';
const phone = {
	viewport: { width: 390, height: 844 },
	hasTouch: true,
	// Firefox cannot pretend to be a phone.
	isMobile: browserName !== 'firefox',
	deviceScaleFactor: 2,
};
const screens = {
	testMatch: 'screens.spec.mjs',
	dependencies: [ 'sign-in' ],
};

// "work" runs alone after the pictures: it changes names and colors.
export default defineConfig( {
	testDir: '.',
	outputDir: '../../test-results/traces',
	timeout: 60_000,
	fullyParallel: true,
	workers: 3,
	reporter: 'list',
	use: {
		browserName,
		baseURL: 'http://127.0.0.1:8080',
		storageState: STATE,
		screenshot: 'only-on-failure',
	},
	projects: [
		{
			name: 'sign-in',
			testMatch: 'sign-in.setup.mjs',
			use: { ...computer, storageState: NOBODY },
		},
		{ name: 'light', ...screens, use: computer },
		{
			name: 'dark',
			...screens,
			use: { ...computer, colorScheme: 'dark' },
		},
		{ name: 'phone', ...screens, use: phone },
		{
			name: 'work',
			testMatch: 'work.spec.mjs',
			use: process.env.PRESSYLO_DEVICE === 'phone' ? phone : computer,
		},
	],
} );
