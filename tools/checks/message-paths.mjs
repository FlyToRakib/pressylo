/**
 * Compares the pages that messages open with the pages of the Newsroom.
 */
import { readdirSync, readFileSync } from 'node:fs';
import path from 'node:path';
import { ROOT } from './project-files.mjs';

const read = ( folder, ending ) =>
	readdirSync( path.join( ROOT, folder ), { recursive: true } )
		.filter( ( name ) => name.endsWith( ending ) )
		.map( ( name ) => [
			path.basename( name ),
			readFileSync( path.join( ROOT, folder, name ), 'utf8' ),
		] );

/**
 * @return {{broken: string[], count: number}} Messages with a wrong page, and
 *                                              how many were looked at.
 */
export function findBrokenPaths() {
	const pages = new Set(
		read( 'plugin/app/modules', 'register.ts' ).flatMap( ( [ , text ] ) =>
			[ ...text.matchAll( /path:\s*'([^']+)'/g ) ].map( ( [ , found ] ) =>
				found.replace( /^\//, '' ).replace( /\$\w+/g, '*' )
			)
		)
	);
	const paths = read( 'plugin/src', '.php' ).flatMap( ( [ file, text ] ) =>
		[
			...text.matchAll(
				/new NewNotification\(\s*[^,]+,\s*(?:"([^"]+)"|'([^']+)')[,\s]/g
			),
		].map( ( [ , long, short ] ) => [
			file,
			( long ?? short )
				.replace( /^\//, '' )
				.replace( /[?#].*$/, '' )
				.replace( /\{[^}]*\}/g, '*' ),
		] )
	);
	const has = ( page ) =>
		pages.has( page ) || pages.has( page.replace( /[^/]+$/, '*' ) );
	return {
		broken: paths
			.filter( ( [ , page ] ) => page && ! has( page ) )
			.map( ( [ file, page ] ) => `${ file }: ${ page }` ),
		count: paths.length,
	};
}
