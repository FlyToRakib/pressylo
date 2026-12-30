/**
 * JavaScript rules: the WordPress standard.
 */
const wordpressConfig = require( '@wordpress/scripts/config/eslint.config.cjs' );

module.exports = [
	{ ignores: [ '**/build/', '**/vendor/', 'dist/', 'private/', '.cache/' ] },
	...wordpressConfig,
	{
		files: [ 'tools/**', '*.config.*', '.prettierrc.cjs' ],
		rules: { 'import/no-extraneous-dependencies': 'off' },
	},
	{
		files: [
			'plugin/assets/service-worker.js',
			'plugin/assets/push-worker.js',
		],
		languageOptions: {
			globals: { self: 'readonly', caches: 'readonly' },
		},
	},
	{
		// TypeScript describes the parameters itself.
		files: [ 'plugin/app/**/*.{ts,tsx}' ],
		rules: {
			'jsdoc/require-param': 'off',
			// Only in dialogs and on pages with one thing to do, where the focus must go somewhere.
			'jsx-a11y/no-autofocus': 'off',
		},
	},
	{
		// These tests need no package, only Node.
		files: [ 'tools/**/*.test.mjs' ],
		rules: { 'vitest/no-import-node-test': 'off' },
	},
	{
		// Tests of the difficult parts: they run in Node and hand code to a browser.
		files: [ 'tools/proofs/**' ],
		languageOptions: {
			globals: {
				DataTransfer: 'readonly',
				ClipboardEvent: 'readonly',
				__ENV: 'readonly',
				__VU: 'readonly',
				__ITER: 'readonly',
			},
		},
		rules: {
			'no-console': 'off',
			// k6 brings its own modules.
			'import/no-unresolved': [ 'error', { ignore: [ '^k6' ] } ],
			'@wordpress/no-global-active-element': 'off',
		},
	},
];
