import { defineAction, type ListItem } from '@pressylo/data';

export const listClassifieds = defineAction(
	'classifieds.list_classifieds',
	'GET'
);
export const createClassified = defineAction(
	'classifieds.create_classified',
	'POST'
);
export const updateClassified = defineAction(
	'classifieds.update_classified',
	'POST'
);
export const approveClassified = defineAction(
	'classifieds.approve_classified',
	'POST'
);
export const endClassified = defineAction(
	'classifieds.end_classified',
	'POST'
);

export type Classified = ListItem< 'classifieds.list_classifieds' >;
