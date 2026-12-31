import { type ActionOutput, defineAction } from '@pressylo/data';

export const listAccounts = defineAction(
	'social_publishing.list_connected_accounts',
	'GET'
);
export const connectAccount = defineAction(
	'social_publishing.connect_account',
	'POST'
);
export const finishSignIn = defineAction(
	'social_publishing.finish_account_sign_in',
	'POST'
);
export const updateAccount = defineAction(
	'social_publishing.update_connected_account',
	'POST'
);
export const disconnectAccount = defineAction(
	'social_publishing.disconnect_account',
	'POST'
);
export const listPosts = defineAction(
	'social_publishing.list_social_posts',
	'GET'
);
export const publishPost = defineAction(
	'social_publishing.publish_social_post',
	'POST'
);
export const previewPost = defineAction(
	'social_publishing.preview_social_post',
	'GET'
);
export const schedulePost = defineAction(
	'social_publishing.schedule_social_post',
	'POST'
);
export const retryPost = defineAction(
	'social_publishing.retry_social_post',
	'POST'
);
export const cancelPost = defineAction(
	'social_publishing.cancel_social_post',
	'POST'
);

type Known = ActionOutput< 'social_publishing.list_connected_accounts' >;
export type Account = Known[ 'accounts' ][ number ];
export type Network = Known[ 'networks' ][ number ];
export type SocialPost =
	ActionOutput< 'social_publishing.list_social_posts' >[ 'items' ][ number ];
