import { defineAction } from '@pressylo/data';

export const listNotifications = defineAction(
	'platform.list_notifications',
	'GET'
);
export const markRead = defineAction(
	'platform.mark_notifications_read',
	'POST'
);
