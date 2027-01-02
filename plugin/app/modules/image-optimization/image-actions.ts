import { type ActionOutput, defineAction } from '@pressylo/data';

export const getWork = defineAction(
	'image_optimization.get_image_work',
	'GET'
);
export const startWork = defineAction(
	'image_optimization.start_image_work',
	'POST'
);
export const pauseWork = defineAction(
	'image_optimization.pause_image_work',
	'POST'
);

export type Work = ActionOutput< 'image_optimization.get_image_work' >;
