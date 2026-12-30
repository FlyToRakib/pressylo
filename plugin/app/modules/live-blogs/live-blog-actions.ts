import { type ActionOutput, defineAction } from '@pressylo/data';

export const listUpdates = defineAction(
	'live_blogs.list_live_updates',
	'GET'
);
export const publishUpdate = defineAction(
	'live_blogs.publish_live_update',
	'POST'
);
export const updateUpdate = defineAction(
	'live_blogs.update_live_update',
	'POST'
);
export const pinUpdate = defineAction( 'live_blogs.pin_live_update', 'POST' );
export const removeUpdate = defineAction(
	'live_blogs.remove_live_update',
	'POST'
);
export const startLiveBlog = defineAction(
	'live_blogs.start_live_blog',
	'POST'
);
export const endLiveBlog = defineAction( 'live_blogs.end_live_blog', 'POST' );

export type LiveBlog = ActionOutput< 'live_blogs.list_live_updates' >;
export type LiveUpdate = LiveBlog[ 'updates' ][ number ];
