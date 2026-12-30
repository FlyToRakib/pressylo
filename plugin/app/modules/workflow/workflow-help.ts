import type { HelpArticle } from '@pressylo/app';
import { __ } from '@wordpress/i18n';

const getArticles = (): HelpArticle[] => [
	{
		key: 'approve-article',
		title: __( 'Approve or send back an article', 'pressylo' ),
		steps: [
			__( 'Open the Inbox. It shows what waits for you.', 'pressylo' ),
			__(
				'Press "Approve", or open the article to read it first.',
				'pressylo'
			),
			__(
				'"Send back" asks what is missing. The writer reads your words.',
				'pressylo'
			),
		],
		keywords: __( 'inbox review return check', 'pressylo' ),
	},
	{
		key: 'talk-about-article',
		title: __( 'Talk about an article', 'pressylo' ),
		steps: [
			__( 'Open the article and choose "Comments".', 'pressylo' ),
			__(
				'Click into a paragraph first, when your words are about it.',
				'pressylo'
			),
			__(
				'Add the names of people who should know. They get a message.',
				'pressylo'
			),
			__( 'Readers never see these comments.', 'pressylo' ),
		],
		keywords: __( 'mention note question', 'pressylo' ),
	},
	{
		key: 'choose-workflow',
		title: __( 'Choose who has to approve', 'pressylo' ),
		permission: 'manage_workflows',
		steps: [
			__( 'Open "Settings", then "Workflow".', 'pressylo' ),
			__(
				'Choose one for all sections. Single sections can have another one.',
				'pressylo'
			),
			__(
				'Say what must be done before an article goes on.',
				'pressylo'
			),
		],
		keywords: __( 'checklist stages rules approval', 'pressylo' ),
	},
];

export default getArticles;
