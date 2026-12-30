/**
 * Tables that a person opens in another program.
 */
import { saveFile } from './files';

/**
 * A cell. Programs calculate what begins like a formula, and a name that
 * somebody else has written must never do that.
 *
 * @param value What stands in it.
 */
function writeCell( value: string | number ) {
	if ( typeof value === 'number' ) {
		return String( value );
	}
	const text = /^[=+\-@\t\r]/.test( value ) ? `'${ value }` : value;
	return `"${ text.replaceAll( '"', '""' ) }"`;
}

/**
 * Lets the browser save a table.
 *
 * @param name Name of the file, without ending.
 * @param rows Rows with their cells. The first one has the headings.
 */
export const saveTable = (
	name: string,
	rows: Array< Array< string | number > >
) =>
	saveFile(
		// The first sign tells Excel that letters of all languages are inside.
		new Blob(
			[
				'\uFEFF',
				rows
					.map( ( row ) => row.map( writeCell ).join( ',' ) )
					.join( '\r\n' ),
			],
			{ type: 'text/csv;charset=utf-8' }
		),
		`${ name }.csv`
	);
