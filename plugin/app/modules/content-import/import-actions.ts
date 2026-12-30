import { type ActionOutput, defineAction } from '@pressylo/data';

export const listSources = defineAction(
	'content_import.list_import_sources',
	'GET'
);
export const createSource = defineAction(
	'content_import.create_import_source',
	'POST'
);
export const updateSource = defineAction(
	'content_import.update_import_source',
	'POST'
);
export const deleteSource = defineAction(
	'content_import.delete_import_source',
	'POST'
);
export const trustSource = defineAction(
	'content_import.trust_import_source',
	'POST'
);
export const stopPublishing = defineAction(
	'content_import.stop_automatic_publishing',
	'POST'
);
export const runSource = defineAction(
	'content_import.run_import_source',
	'POST'
);
export const submitItem = defineAction( 'content_import.submit_item', 'POST' );
export const listItems = defineAction(
	'content_import.list_imported_items',
	'GET'
);
export const acceptItem = defineAction(
	'content_import.accept_imported_item',
	'POST'
);
export const skipItem = defineAction(
	'content_import.skip_imported_item',
	'POST'
);

export type Source =
	ActionOutput< 'content_import.list_import_sources' >[ 'sources' ][ number ];
export type Item =
	ActionOutput< 'content_import.list_imported_items' >[ 'items' ][ number ];
