/**
 * Reads email addresses from a table that another program has saved.
 */

export interface Person {
	email: string;
	name: string;
}

const ADDRESS = /^[^\s@"<>]+@[^\s@"<>]+\.[^\s@"<>]+$/;

/**
 * Cells of a line. Cells with a comma inside stand in quotation marks.
 *
 * @param line      One line.
 * @param separator Between cells.
 */
const readCells = ( line: string, separator: string ) =>
	Array.from(
		line.matchAll(
			new RegExp(
				`(?:^|\\${ separator })(?:"((?:[^"]|"")*)"|([^\\${ separator }]*))`,
				'g'
			)
		),
		( [ , quoted, plain ] ) =>
			( quoted?.replaceAll( '""', '"' ) ?? plain ?? '' ).trim()
	);

/**
 * Finds the people. Columns are found by what stands in them, so every
 * program's table works.
 *
 * @param text What stands in the file.
 */
export function readPeople( text: string ): Person[] {
	const lines = text
		.replace( /^\uFEFF/, '' )
		.split( /\r\n|\r|\n/ )
		.filter( ( line ) => line.trim() );
	const separator = [ '\t', ';', ',' ].find( ( sign ) =>
		lines[ 0 ]?.includes( sign )
	);
	const rows = lines.map( ( line ) => readCells( line, separator ?? ',' ) );
	const headings = ( rows[ 0 ] ?? [] ).map( ( cell ) => cell.toLowerCase() );
	const hasHeadings = ! rows[ 0 ]?.some( ( cell ) => ADDRESS.test( cell ) );
	const nameAt = hasHeadings
		? headings.findIndex( ( heading ) => /name|নাম/.test( heading ) )
		: -1;
	const found = new Map< string, Person >();
	for ( const cells of rows ) {
		const email = cells.find( ( cell ) => ADDRESS.test( cell ) );
		if ( email ) {
			found.set( email.toLowerCase(), {
				email,
				name: cells[ nameAt ] ?? '',
			} );
		}
	}
	return [ ...found.values() ];
}
