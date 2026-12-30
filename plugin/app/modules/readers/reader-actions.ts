import { defineAction } from '@pressylo/data';

export const listReaders = defineAction( 'readers.list_readers', 'GET' );
export const getReaderNumbers = defineAction(
	'readers.get_reader_numbers',
	'GET'
);
export const suspendReader = defineAction( 'readers.suspend_reader', 'POST' );
export const reactivateReader = defineAction(
	'readers.reactivate_reader',
	'POST'
);
export const deleteReader = defineAction( 'readers.delete_reader', 'POST' );
