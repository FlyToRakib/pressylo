/**
 * Builds the Newsroom: "app" for everybody who is signed in, "sign-in" for the
 * small pages before that, and "reader-security", where readers look after their
 * password and passkeys. React and the translation library come from
 * WordPress. Screens are separate files that load when they are opened.
 */
const path = require( 'path' );
const wordpressConfig = require( '@wordpress/scripts/config/webpack.config' );

const APP = path.join( __dirname, 'plugin/app' );
const LEFT_OUT = [ 'CopyPlugin', 'PhpFilePathsPlugin' ];

/**
 * A file of libraries that several screens share.
 *
 * @param {string} name File name.
 * @param {RegExp} test Which modules.
 * @return {Object} Rule for webpack.
 */
const share = ( name, test ) => ( {
	name,
	test,
	chunks: 'async',
	enforce: true,
	priority: 20,
} );

module.exports = {
	...wordpressConfig,
	entry: {
		app: path.join( APP, 'shell/start.tsx' ),
		'sign-in': path.join( APP, 'sign-in/start.tsx' ),
		'reader-security': path.join( APP, 'reader-security/start.tsx' ),
		blocks: path.join( APP, 'blocks/start.tsx' ),
	},
	resolve: {
		...wordpressConfig.resolve,
		extensions: [ '.tsx', '.ts', '.js', '.json' ],
		alias: Object.fromEntries(
			[ 'data', 'ui', 'app' ].map( ( name ) => [
				`@pressylo/${ name }$`,
				path.join( APP, `packages/${ name }/src/index.ts` ),
			] )
		),
	},
	plugins: wordpressConfig.plugins.filter(
		( plugin ) => ! LEFT_OUT.includes( plugin.constructor.name )
	),
	performance: false,
	optimization: {
		...wordpressConfig.optimization,
		splitChunks: {
			chunks: 'async',
			minSize: 15000,
			cacheGroups: {
				default: false,
				defaultVendors: false,
				// Menus, selections and the search all open lists.
				popovers: {
					...share( 'popovers', /[\\/]node_modules[\\/]/ ),
					minChunks: 2,
					priority: 10,
				},
				// What fields for numbers, days and searching have in common.
				fields: share(
					'form-fields',
					/[\\/]@internationalized[\\/]number[\\/]|[\\/](spinbutton|searchfield|autocomplete)[\\/]|[\\/](SearchField|Autocomplete|FieldError|Group)\./
				),
				dates: share(
					'form-dates',
					/[\\/]@internationalized[\\/]date[\\/]|[\\/](calendar|datepicker)[\\/]|[\\/](DateField|DatePicker|Calendar)\./
				),
			},
		},
	},
	output: {
		...wordpressConfig.output,
		path: path.join( __dirname, 'plugin/build' ),
		filename: '[name].js',
		chunkFilename: '[name].js?version=[contenthash:12]',
		assetModuleFilename: 'fonts/[name][ext]',
		publicPath: 'auto',
		uniqueName: 'pressylo',
		clean: true,
	},
};
