import type { HelpArticle } from '@pressylo/app';
import { __ } from '@wordpress/i18n';

const getArticles = (): HelpArticle[] => [
	{
		key: 'import-source',
		title: __( 'Let another program send articles', 'pressylo' ),
		permission: 'manage_imports',
		steps: [
			__( 'Open "Content import" and press "New source".', 'pressylo' ),
			__(
				'Choose what it is, and tell honestly whether you may print its texts.',
				'pressylo'
			),
			__(
				'For an app, copy the key and give it to the app. The page of the source shows an example.',
				'pressylo'
			),
			__(
				'Press "Send test". A draft appears in "What came in".',
				'pressylo'
			),
		],
		keywords: __( 'import app rss feed csv agency api', 'pressylo' ),
	},
	{
		key: 'import-publish',
		title: __( 'Let a source publish by itself', 'pressylo' ),
		permission: 'manage_imports',
		steps: [
			__( 'Look for some days whether its drafts are good.', 'pressylo' ),
			__(
				'Open the source and press "Allow it". You answer for what goes online.',
				'pressylo'
			),
			__(
				'An article that does not pass all checks waits in the Inbox with the reason.',
				'pressylo'
			),
			__(
				'The button "Stop all" in "Content import" ends it at once.',
				'pressylo'
			),
		],
		keywords: __( 'automatic publish stop trust limit', 'pressylo' ),
	},
];

export default getArticles;
