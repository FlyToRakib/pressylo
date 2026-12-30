import type { HelpArticle } from '@pressylo/app';
import { __ } from '@wordpress/i18n';

const getArticles = (): HelpArticle[] => [
	{
		key: 'write-article',
		title: __( 'Write an article', 'pressylo' ),
		permission: 'create_articles',
		steps: [
			__( 'Press "New article".', 'pressylo' ),
			__( 'Write the headline, then the text below it.', 'pressylo' ),
			__(
				'Type "/" on an empty line for a picture, a heading or a list.',
				'pressylo'
			),
			__( 'Choose section and picture on the right.', 'pressylo' ),
			__(
				'You do not need to save. A draft is saved by itself while you write.',
				'pressylo'
			),
		],
		keywords: __( 'editor draft save', 'pressylo' ),
	},
	{
		key: 'publish-article',
		title: __( 'Publish an article', 'pressylo' ),
		permission: 'publish_articles',
		steps: [
			__( 'Open the article and press "Publish".', 'pressylo' ),
			__( 'Choose now or a later moment.', 'pressylo' ),
			__(
				'Changes in a published article appear only after you press "Update".',
				'pressylo'
			),
		],
		keywords: __( 'schedule later online', 'pressylo' ),
	},
	{
		key: 'old-version',
		title: __( 'Bring an earlier version back', 'pressylo' ),
		steps: [
			__( 'Open the article, then "History" in the menu.', 'pressylo' ),
			__( 'Choose a version. You see what is different.', 'pressylo' ),
			__(
				'Press "Bring back". The version of now is kept, too.',
				'pressylo'
			),
		],
	},
	{
		key: 'show-draft',
		title: __( 'Show a draft to somebody outside', 'pressylo' ),
		permission: 'share_previews',
		steps: [
			__(
				'Open the article and look for "Share the draft" on the right.',
				'pressylo'
			),
			__(
				'Make a link and send it. It opens only this article, for some days.',
				'pressylo'
			),
		],
		keywords: __( 'preview link lawyer', 'pressylo' ),
	},
];

export default getArticles;
