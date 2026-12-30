import type { HelpArticle } from '@pressylo/app';
import { __ } from '@wordpress/i18n';

const getArticles = (): HelpArticle[] => [
	{
		key: 'ai-connect',
		title: __( 'Switch AI on', 'pressylo' ),
		permission: 'manage_ai',
		steps: [
			__(
				'Make an account at one of the AI services and create a key there.',
				'pressylo'
			),
			__(
				'Open Settings, AI. Press "Connect" and paste the key.',
				'pressylo'
			),
			__(
				'Choose for each task: people, AI suggests, or AI does it.',
				'pressylo'
			),
			__(
				'Set the most money for a month. Then AI pauses by itself.',
				'pressylo'
			),
		],
		keywords: __( 'ai key service model cost', 'pressylo' ),
	},
	{
		key: 'ai-write',
		title: __( 'Let AI write a draft', 'pressylo' ),
		permission: 'use_ai',
		steps: [
			__( 'Open "Articles" and press "Write with AI".', 'pressylo' ),
			__(
				'Say what it is about. Add your facts, notes or addresses of sources.',
				'pressylo'
			),
			__(
				'You can leave the page. A message tells you when the draft is ready.',
				'pressylo'
			),
			__(
				'Check every sentence that is marked in "AI". Only then it can be published.',
				'pressylo'
			),
		],
		keywords: __( 'ai write draft article source', 'pressylo' ),
	},
	{
		key: 'ai-prepare',
		title: __( 'Let AI fill in the rest', 'pressylo' ),
		permission: 'use_ai',
		steps: [
			__( 'Open an article and then "AI" beside the text.', 'pressylo' ),
			__( 'Press "Prepare the article".', 'pressylo' ),
			__(
				'Change what is not right, remove the tick from what you do not want, and press "Take these".',
				'pressylo'
			),
			__( 'With "Undo" it is as before.', 'pressylo' ),
		],
		keywords: __( 'ai topics section search description', 'pressylo' ),
	},
	{
		key: 'ai-assistant',
		title: __( 'Ask the assistant', 'pressylo' ),
		permission: 'use_ai',
		steps: [
			__( 'Open "Assistant" and ask in your own words.', 'pressylo' ),
			__(
				'When it wants to change something, it shows you what. Press "Yes, do it" or "No".',
				'pressylo'
			),
		],
		keywords: __( 'ai assistant question change', 'pressylo' ),
	},
];

export default getArticles;
