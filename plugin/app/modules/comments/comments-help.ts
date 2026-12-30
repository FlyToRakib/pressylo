import type { HelpArticle } from '@pressylo/app';
import { __ } from '@wordpress/i18n';

const getArticles = (): HelpArticle[] => [
	{
		key: 'approve-comments',
		title: __( 'Approve and answer comments', 'pressylo' ),
		permission: 'moderate_comments',
		steps: [
			__( 'Open "Comments" and choose the state "Waiting".', 'pressylo' ),
			__(
				'Press "Approve", or press "Answer". An answer approves the comment, too.',
				'pressylo'
			),
			__(
				'Behind the three dots you find "Edit", spam, trash, and the mark for a good comment.',
				'pressylo'
			),
		],
		keywords: __( 'moderate reply spam trash highlight', 'pressylo' ),
	},
	{
		key: 'block-words',
		title: __( 'Block words and addresses', 'pressylo' ),
		permission: 'manage_settings',
		steps: [
			__( 'Open the settings and choose "Comments".', 'pressylo' ),
			__(
				'Write one word or address in each line, and save.',
				'pressylo'
			),
		],
		keywords: __( 'blocklist bad words close comments', 'pressylo' ),
	},
];

export default getArticles;
