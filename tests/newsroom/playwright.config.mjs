/**
 * Browser tests of the Newsroom. They run on GitHub against a fresh WordPress,
 * see tools/wordpress/check-newsroom.sh.
 */
import { defineConfig } from '@playwright/test';
import { NOBODY } from './tools.mjs';

const STATE = 'test-results/owner.json';
const computer = { viewport: { width: 1440, height: 900 } };
const phone = {
	viewport: { width: 390, height: 844 },
	hasTouch: true,
	isMobile: true,
	deviceScaleFactor: 2,
};
const screens = {
	testMatch: 'screens.spec.mjs',
	dependencies: [ 'sign-in' ],
};

export default defineConfig( {
	testDir: '.',
	outputDir: '../../test-results/traces',
	timeout: 60_000,
	fullyParallel: true,
	workers: 3,
	reporter: 'list',
	use: { baseURL: 'http://127.0.0.1:8080', storageState: STATE },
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
			// After the pictures: it changes names and colors.
			dependencies: [ 'light', 'dark', 'phone' ],
			use: computer,
		},
	],
} );
