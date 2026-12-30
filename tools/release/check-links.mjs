/**
 * Opens every address that people find in the readmes, headers and texts of
 * both products. A dead one stops the release. Some websites refuse programs:
 * those are listed, and a person opens them.
 */
import { globSync, readFileSync } from 'node:fs';

const FILES = [
	'plugin/readme.txt',
	'plugin/pressylo.php',
	'theme/readme.txt',
	'theme/style.css',
	'README.md',
	'SECURITY.md',
	...globSync( 'plugin/{src,app,lib}/**/*.{php,ts,tsx}' ),
	...globSync( 'theme/**/*.php' ),
];
// Addresses that programs use, examples, and names of data formats.
const NO_PAGES =
	/example\.|localhost|127\.0\.0\.1|[{}$%<]|\/\/(api|graph|gmail|email|oauth2|generativelanguage|login)\.|www\.googleapis|accounts\.google|w3\.org|schema\.org|sitemaps\.org|google\.com\/schemas|yahoo\.com\/mrss|doubleclick|googlesyndication|googletagmanager|openai\.azure\.com|wa\.me|\/(share|sharer|intent)|microsoftonline/;
const found = new Map();
for ( const file of FILES ) {
	for ( const [ match ] of readFileSync( file, 'utf8' ).matchAll(
		/https?:\/\/[^\s"'`)\]>\\*,]+/g
	) ) {
		const address = match.replace( /[.;:]+$/, '' );
		if ( ! NO_PAGES.test( address ) && address.includes( '.' ) ) {
			found.set( address, file );
		}
	}
}

const open = async ( address ) => {
	for ( let attempt = 0; attempt < 3; attempt++ ) {
		try {
			const { status } = await fetch( address, {
				headers: { 'user-agent': 'Mozilla/5.0 (link check)' },
				signal: AbortSignal.timeout( 20_000 ),
			} );
			if ( status < 500 ) {
				return status;
			}
		} catch {
			// Once more.
		}
	}
	return 0;
};

let isGood = true;
for ( const [ address, file ] of found ) {
	const status = await open( address );
	if ( [ 401, 403, 405, 429, 999 ].includes( status ) ) {
		process.stdout.write( `BY HAND ${ address } (${ status })\n` );
	} else if ( status !== 200 ) {
		isGood = false;
		process.stdout.write(
			`DEAD ${ address } (${ status }) in ${ file }\n`
		);
	}
}
process.stdout.write( `${ found.size } addresses\n` );
process.exit( isGood ? 0 : 1 );
