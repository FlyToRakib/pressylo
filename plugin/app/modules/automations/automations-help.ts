import type { HelpArticle } from '@pressylo/app';
import { __ } from '@wordpress/i18n';

const getArticles = (): HelpArticle[] => [
	{
		key: 'make-automation',
		title: __( 'Let work be done by itself', 'pressylo' ),
		permission: 'manage_automations',
		steps: [
			__(
				'Open "Automations" and take an example, or press "New automation".',
				'pressylo'
			),
			__(
				'Choose when it runs, which articles it is for, and what is done.',
				'pressylo'
			),
			__(
				'Save it, open it again and use "Try it". You see what would happen, and nothing is sent.',
				'pressylo'
			),
		],
		keywords: __( 'automatic rule event workflow schedule', 'pressylo' ),
	},
	{
		key: 'automation-stopped',
		title: __( 'An automation has stopped', 'pressylo' ),
		permission: 'manage_automations',
		steps: [
			__(
				'It works with the rights of the person who saved it last. If they lose a right, it stops.',
				'pressylo'
			),
			__(
				'Open it. The reason stands at the top. Somebody with the right switches it on and saves it.',
				'pressylo'
			),
			__(
				'In "What they did" you can repeat steps that did not work.',
				'pressylo'
			),
		],
		keywords: __( 'paused failed error repeat', 'pressylo' ),
	},
];

export default getArticles;
