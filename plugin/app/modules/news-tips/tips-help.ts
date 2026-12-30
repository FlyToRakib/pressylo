import type { HelpArticle } from '@pressylo/app';
import { __ } from '@wordpress/i18n';

const getArticles = (): HelpArticle[] => [
	{
		key: 'protect-a-source',
		title: __( 'Work with a news tip and protect the source', 'pressylo' ),
		permission: 'view_news_tips',
		steps: [
			__(
				'Open “News tips”. The log remembers who opened which tip.',
				'pressylo'
			),
			__(
				'Give it to one person, or make an assignment. An assignment gets only the words that you write, never the contact.',
				'pressylo'
			),
			__(
				'Delete the tip as soon as you do not need it. Otherwise it is deleted after 180 days.',
				'pressylo'
			),
		],
		keywords: __(
			'source confidential whistleblower anonymous leak',
			'pressylo'
		),
	},
];

export default getArticles;
