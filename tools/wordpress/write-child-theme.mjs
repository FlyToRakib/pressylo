/**
 * Writes the child theme of the developer guide into a folder, so the test runs
 * exactly what developers copy: node write-child-theme.mjs <guide> <folder>
 */
import { mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import path from 'node:path';

const [ , , guide, folder ] = process.argv;
const text = readFileSync( guide, 'utf8' ).replaceAll( '\r\n', '\n' );
const files = [
	...text.matchAll( /<!-- file: (\S+) -->\n```\w+\n(.*?)\n```/gs ),
];
if ( files.length !== 3 ) {
	throw new Error( `The guide has ${ files.length } files instead of 3.` );
}
for ( const [ , name, code ] of files ) {
	const file = path.join( folder, name );
	mkdirSync( path.dirname( file ), { recursive: true } );
	writeFileSync( file, `${ code }\n` );
}
