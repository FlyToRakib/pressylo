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
		// These tests need no package, only Node.
		files: [ 'tools/**/*.test.mjs' ],
		rules: { 'vitest/no-import-node-test': 'off' },
	},
];
