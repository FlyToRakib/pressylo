import { type ActionOutput, defineAction } from '@pressylo/data';

export const listEditions = defineAction(
	'epaper.list_epaper_editions',
	'GET'
);
export const getEdition = defineAction( 'epaper.get_epaper_edition', 'GET' );
export const createEdition = defineAction(
	'epaper.create_epaper_edition',
	'POST'
);
export const updateEdition = defineAction(
	'epaper.update_epaper_edition',
	'POST'
);
export const publishEdition = defineAction(
	'epaper.publish_epaper_edition',
	'POST'
);
export const unpublishEdition = defineAction(
	'epaper.unpublish_epaper_edition',
	'POST'
);
export const deleteEdition = defineAction(
	'epaper.delete_epaper_edition',
	'POST'
);

export type Edition = ActionOutput< 'epaper.get_epaper_edition' >;
