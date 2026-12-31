/**
 * Saves a report in a file. The audit log knows about it first.
 */
import { defineAction, runAction, saveTable } from '@pressylo/data';
import { showError } from '@pressylo/ui';

const recordExport = defineAction( 'platform.record_export', 'POST' );

export async function saveReport(
	name: string,
	rows: Array< Array< string | number > >
) {
	try {
		await runAction( recordExport, {
			name,
			line_count: Math.max( 0, rows.length - 1 ),
		} );
		saveTable( name, rows );
	} catch ( error ) {
		showError( error );
	}
}
