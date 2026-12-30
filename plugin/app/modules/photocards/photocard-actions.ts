import {
	type ActionInput,
	type ActionOutput,
	defineAction,
} from '@pressylo/data';

export const listPhotocards = defineAction(
	'photocards.list_photocards',
	'GET'
);
export const getPhotocard = defineAction( 'photocards.get_photocard', 'GET' );
export const previewPhotocard = defineAction(
	'photocards.preview_photocard',
	'GET'
);
export const createPhotocard = defineAction(
	'photocards.create_photocard',
	'POST'
);
export const updatePhotocard = defineAction(
	'photocards.update_photocard',
	'POST'
);
export const deletePhotocard = defineAction(
	'photocards.delete_photocard',
	'POST'
);
export const createTopStoriesCards = defineAction(
	'photocards.create_top_stories_cards',
	'POST'
);
export const listTemplates = defineAction(
	'photocards.list_photocard_templates',
	'GET'
);
export const createTemplate = defineAction(
	'photocards.create_photocard_template',
	'POST'
);
export const updateTemplate = defineAction(
	'photocards.update_photocard_template',
	'POST'
);

export type Photocard = ActionOutput< 'photocards.get_photocard' >;
export type CardFields = NonNullable<
	ActionInput< 'photocards.update_photocard' >[ 'fields' ]
>;
export type Template =
	ActionOutput< 'photocards.list_photocard_templates' >[ 'templates' ][ number ];
export type Design = Template[ 'design' ];
export type Size = Photocard[ 'size' ];
