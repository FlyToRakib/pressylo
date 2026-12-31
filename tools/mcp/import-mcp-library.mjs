/**
 * Copies the official MCP packages of WordPress into plugin/lib/mcp and gives
 * them our own names, so another plugin with another version can never clash
 * with ours. Run it again for a new version:
 *
 *   node tools/mcp/import-mcp-library.mjs <mcp-adapter folder> <php-mcp-schema folder>
 *
 * @package
 */

import {
	cpSync,
	mkdirSync,
	readdirSync,
	readFileSync,
	rmSync,
	writeFileSync,
} from 'node:fs';
import { join, resolve } from 'node:path';

const [ adapter, schema ] = process.argv.slice( 2 );
if ( ! adapter || ! schema ) {
	throw new Error( 'Name the folders of both packages.' );
}

const out = resolve( 'plugin/lib/mcp' );

/**
 * Parts that only a plugin of its own needs.
 */
const NOT_NEEDED = [
	'Autoloader.php',
	'Plugin.php',
	'Cli',
	'Servers',
	join( 'Core', 'McpAdapter.php' ),
];

/**
 * Each name of theirs and the one we use.
 */
const NAMES = [
	[ /WP\\MCP\b/g, 'Pressylo\\Library\\Mcp' ],
	[ /WP\\\\MCP\b/g, 'Pressylo\\\\Library\\\\Mcp' ],
	[ /WP\\McpSchema\b/g, 'Pressylo\\Library\\McpSchema' ],
	[ /WP\\\\McpSchema\b/g, 'Pressylo\\\\Library\\\\McpSchema' ],
	[ /\bmcp_adapter_/g, 'pressylo_mcp_' ],
	[ /'mcp-adapter'/g, "'pressylo'" ],
];

function rename( folder ) {
	for ( const entry of readdirSync( folder, { withFileTypes: true } ) ) {
		const path = join( folder, entry.name );
		if ( entry.isDirectory() ) {
			rename( path );
		} else if ( entry.name.endsWith( '.php' ) ) {
			const text = readFileSync( path, 'utf8' );
			writeFileSync(
				path,
				guard(
					NAMES.reduce(
						( result, [ from, to ] ) => result.replace( from, to ),
						text
					)
				)
			);
		}
	}
}

/**
 * WordPress wants that no file does anything when a browser opens it, and that
 * a message which is not escaped says why.
 *
 * @param {string} text A PHP file.
 */
function guard( text ) {
	const reason =
		'// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The messages go into JSON answers, never into a page.';
	const stop =
		"if ( ! defined( 'ABSPATH' ) ) {\n\texit;\n}" +
		( /\bthrow /.test( text ) ? `\n\n${ reason }` : '' );
	return text.includes( "defined( 'ABSPATH' ) || exit;" )
		? text.replace( "defined( 'ABSPATH' ) || exit;", stop )
		: text.replace(
				/^namespace [^;]+;$/m,
				( line ) => `${ line }\n\n${ stop }`
			);
}

const readVersion = ( file, pattern ) =>
	readFileSync( file, 'utf8' ).match( pattern )?.[ 1 ] ?? 'unknown';

rmSync( out, { recursive: true, force: true } );
mkdirSync( out, { recursive: true } );
cpSync( join( adapter, 'includes' ), join( out, 'adapter' ), {
	recursive: true,
} );
cpSync( join( schema, 'src' ), join( out, 'schema' ), { recursive: true } );
for ( const name of NOT_NEEDED ) {
	rmSync( join( out, 'adapter', name ), { recursive: true, force: true } );
}
rename( out );
cpSync( join( adapter, 'LICENSE.md' ), join( out, 'adapter', 'license.txt' ) );
cpSync( join( schema, 'LICENSE.md' ), join( out, 'schema', 'license.txt' ) );
writeFileSync(
	join( out, 'readme.txt' ),
	`Two packages of the WordPress project, GPL-2.0-or-later:

- wordpress/mcp-adapter ${ readVersion(
		join( adapter, 'readme.txt' ),
		/Stable tag:\s*(\S+)/
	) }, https://github.com/WordPress/mcp-adapter
- wordpress/php-mcp-schema ${ readVersion(
		join( schema, 'CHANGELOG.md' ),
		/^## \[?v?(\d[\d.]*)/m
	) }, https://github.com/WordPress/php-mcp-schema

Changed by Pressylo: names of namespaces, hooks and the text domain, each file
stops when it is called directly, and files that throw errors have a comment
for the coding rules. Left out:
the plugin file, the commands and the standard server. Nothing else is changed.
Made by tools/mcp/import-mcp-library.mjs. Do not edit these files.
`
);
