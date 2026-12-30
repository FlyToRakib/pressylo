import { type ActionOutput, defineAction } from '@pressylo/data';

export const listNewsletters = defineAction(
	'newsletters.list_newsletters',
	'GET'
);
export const createNewsletter = defineAction(
	'newsletters.create_newsletter',
	'POST'
);
export const updateNewsletter = defineAction(
	'newsletters.update_newsletter',
	'POST'
);
export const deleteNewsletter = defineAction(
	'newsletters.delete_newsletter',
	'POST'
);
export const listIssues = defineAction(
	'newsletters.list_newsletter_issues',
	'GET'
);
export const getIssue = defineAction(
	'newsletters.get_newsletter_issue',
	'GET'
);
export const createIssue = defineAction(
	'newsletters.create_newsletter_issue',
	'POST'
);
export const updateIssue = defineAction(
	'newsletters.update_newsletter_issue',
	'POST'
);
export const deleteIssue = defineAction(
	'newsletters.delete_newsletter_issue',
	'POST'
);
export const sendTest = defineAction( 'newsletters.send_test_issue', 'POST' );
export const sendIssue = defineAction(
	'newsletters.send_newsletter_issue',
	'POST'
);
export const stopIssue = defineAction(
	'newsletters.stop_newsletter_issue',
	'POST'
);
export const listSubscribers = defineAction(
	'newsletters.list_subscribers',
	'GET'
);
export const exportSubscribers = defineAction(
	'newsletters.export_subscribers',
	'POST'
);
export const importSubscribers = defineAction(
	'newsletters.import_subscribers',
	'POST'
);
export const deleteSubscriber = defineAction(
	'newsletters.delete_subscriber',
	'POST'
);

export type Newsletter =
	ActionOutput< 'newsletters.list_newsletters' >[ 'newsletters' ][ number ];
export type Issue = ActionOutput< 'newsletters.get_newsletter_issue' >;
