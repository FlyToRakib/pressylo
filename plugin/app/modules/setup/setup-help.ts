import type { HelpArticle } from '@pressylo/app';
import { __ } from '@wordpress/i18n';

const getArticles = (): HelpArticle[] => [
	{
		key: 'set-up-the-newspaper',
		title: __( 'Set up the newspaper', 'pressylo' ),
		permission: 'manage_settings',
		steps: [
			__(
				'Open Home and press “Start”. Later, press Ctrl+K or ⌘K and search for “Set up your newspaper”.',
				'pressylo'
			),
			__(
				'Answer one question after the other. Only the name is needed. “Skip” keeps the good setting that is there already.',
				'pressylo'
			),
			__(
				'Stop when you like. Each step is saved when you leave it.',
				'pressylo'
			),
			__(
				'Afterwards Home shows your next steps. They tick themselves.',
				'pressylo'
			),
		],
		keywords: __( 'start begin wizard first country logo', 'pressylo' ),
	},
];

export default getArticles;
