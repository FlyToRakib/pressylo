import type { HelpArticle } from '@pressylo/app';
import { __ } from '@wordpress/i18n';

const getArticles = (): HelpArticle[] => [
	{
		key: 'ai-apps',
		title: __( 'Use Claude, ChatGPT or another AI app', 'pressylo' ),
		permission: 'connect_ai_apps',
		steps: [
			__( 'Open "My account" and then "My AI apps".', 'pressylo' ),
			__(
				'Copy the address and add it in your app as a connector.',
				'pressylo'
			),
			__(
				'The app sends you to the Newsroom. Say what it may do.',
				'pressylo'
			),
			__(
				'What the app wants to change waits in "Changes by AI" until you say yes.',
				'pressylo'
			),
		],
		keywords: __( 'mcp connector claude chatgpt cursor', 'pressylo' ),
	},
];

export default getArticles;
