import { defineAction } from '@pressylo/data';

export const listPushMessages = defineAction(
	'web_push.list_push_messages',
	'GET'
);
export const getPushAudience = defineAction(
	'web_push.get_push_audience',
	'GET'
);
export const sendPushMessage = defineAction(
	'web_push.send_push_message',
	'POST'
);
