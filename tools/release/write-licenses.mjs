/**
 * Writes plugin/build/third-party-licenses.txt: the licence texts of all packages
 * that are built into the Newsroom, and of fonts and tables of letters.
 */
import fs from 'node:fs';
import path from 'node:path';

const ROOT = path.join( import.meta.dirname, '../..' );
// Only its basic styles are built in.
const ALSO_BUILT_IN = [ 'tailwindcss' ];
const LICENSE_FILE = /^(licen[sc]e|copying|notice)(\.(md|txt))?$/i;

const readJson = ( file ) => JSON.parse( fs.readFileSync( file, 'utf8' ) );

/**
 * Packages can lie beside the one that needs them, or further up.
 *
 * @param {string} name Its name.
 * @param {string} from Folder of the other one.
 */
function findPackage( name, from ) {
	for ( let folder = from; ; folder = path.dirname( folder ) ) {
		const found = path.join( folder, 'node_modules', name );
		if ( fs.existsSync( path.join( found, 'package.json' ) ) ) {
			return found;
		}
		if ( folder === path.dirname( folder ) ) {
			return null;
		}
	}
}

const found = new Map();
function add( name, from ) {
	const folder = findPackage( name, from );
	if ( ! folder || found.has( folder ) || name.startsWith( '@types/' ) ) {
		return;
	}
	const about = readJson( path.join( folder, 'package.json' ) );
	const texts = fs
		.readdirSync( folder )
		.filter( ( file ) => LICENSE_FILE.test( file ) )
		.map( ( file ) =>
			fs
				.readFileSync( path.join( folder, file ), 'utf8' )
				.replace( /\r\n/g, '\n' )
				.trim()
		);
	found.set( folder, {
		title: `${ about.name } ${ about.version } (${ about.license })`,
		text: texts.join( '\n\n' ),
	} );
	Object.keys( about.dependencies ?? {} ).forEach( ( needed ) =>
		add( needed, fs.realpathSync( folder ) )
	);
}
[
	...Object.keys(
		readJson( path.join( ROOT, 'package.json' ) ).dependencies
	),
	...ALSO_BUILT_IN,
].forEach( ( name ) => add( name, ROOT ) );

// Many packages share one text.
const byText = new Map();
for ( const { title, text } of found.values() ) {
	byText.set( text, [ ...( byText.get( text ) ?? [] ), title ] );
}
const parts = [ ...byText ]
	.map( ( [ text, titles ] ) => [ titles.sort().join( '\n' ), text ] )
	.sort( ( [ a ], [ b ] ) => a.localeCompare( b, 'en' ) )
	.map(
		( [ titles, text ] ) =>
			`${ titles }\n\n${ text || 'The package has no licence text of its own.' }`
	);
const read = ( file ) =>
	fs
		.readFileSync( path.join( ROOT, file ), 'utf8' )
		.replace( /\r\n/g, '\n' )
		.trim();
parts.push(
	`Noto Sans, Noto Sans Bengali, Noto Naskh Arabic\n\n${ read( 'plugin/lib/text/fonts/OFL.txt' ) }`,
	`Unicode Character Database 15.1\n\n${ read( 'tools/release/unicode-license.txt' ) }`
);
const line = `\n\n${ '='.repeat( 78 ) }\n\n`;
fs.writeFileSync(
	path.join( ROOT, 'plugin/build/third-party-licenses.txt' ),
	`Licences of what is built into Pressylo. Action Scheduler and the MCP Adapter\nbring theirs in their own folders.${ line }${ parts.join( line ) }\n`
);
process.stdout.write( `${ found.size } packages, ${ byText.size } texts\n` );
