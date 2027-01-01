import type { HelpArticle } from '@pressylo/app';
import { __ } from '@wordpress/i18n';

const getArticles = (): HelpArticle[] => [
	{
		key: 'push-to-readers',
		title: __( 'Send news to phones', 'pressylo' ),
		permission: 'manage_push',
		steps: [
			__(
				'Readers press "Get notifications" at the end of the website, or the bell beside "Follow".',
				'pressylo'
			),
			__(
				'Every new article goes by itself to those who follow it. Breaking news goes to everybody who wants it.',
				'pressylo'
			),
			__(
				'In the settings of an article you can change the words, or send nothing.',
				'pressylo'
			),
			__(
				'For something else open "Push messages" and press "New message".',
				'pressylo'
			),
		],
		keywords: __( 'notification bell alert mobile', 'pressylo' ),
	},
	{
		key: 'push-iphone',
		title: __( 'Why does it not work on an iPhone?', 'pressylo' ),
		permission: 'manage_push',
		steps: [
			__(
				'Apple allows it only for websites on the start screen.',
				'pressylo'
			),
			__(
				'The reader presses "Share", then "Add to Home Screen", and opens the website from there.',
				'pressylo'
			),
		],
		keywords: __( 'ios ipad apple safari', 'pressylo' ),
	},
];

export default getArticles;
