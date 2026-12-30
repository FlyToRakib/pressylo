import type { HelpArticle } from '@pressylo/app';
import { __ } from '@wordpress/i18n';

const getArticles = (): HelpArticle[] => [
	{
		key: 'first-newsletter',
		title: __( 'Start a newsletter', 'pressylo' ),
		permission: 'manage_newsletters',
		steps: [
			__(
				'Open "Newsletters" and press "New newsletter". Give it a name and choose which articles it takes.',
				'pressylo'
			),
			__(
				'With a plan, an issue is made by itself. You are told, and one press sends it.',
				'pressylo'
			),
			__(
				'Readers find the form on the website. They must press a button in an email before they get anything.',
				'pressylo'
			),
			__(
				'For more than a few hundred readers, connect an email service in Settings → Email.',
				'pressylo'
			),
		],
		keywords: __( 'mail email subscribe morning briefing', 'pressylo' ),
	},
	{
		key: 'move-subscribers',
		title: __( 'Bring readers from another newsletter', 'pressylo' ),
		permission: 'manage_newsletters',
		steps: [
			__( 'Save your readers there as a CSV file.', 'pressylo' ),
			__(
				'Open "Subscribers", press "Add from a file", choose the file and say how these people agreed.',
				'pressylo'
			),
			__(
				'People who have left here before are never added again.',
				'pressylo'
			),
		],
		keywords: __( 'import csv mailchimp list', 'pressylo' ),
	},
];

export default getArticles;
