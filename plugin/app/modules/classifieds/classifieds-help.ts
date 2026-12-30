import type { HelpArticle } from '@pressylo/app';
import { __ } from '@wordpress/i18n';

const getArticles = (): HelpArticle[] => [
	{
		key: 'approve-a-notice',
		title: __( 'Notices from readers', 'pressylo' ),
		permission: 'manage_classifieds',
		steps: [
			__(
				'Readers send notices with the form on the page “Classifieds”. You get a message.',
				'pressylo'
			),
			__(
				'Open the notice, change what is wrong, and press “Approve”. Press “Decline” if it does not fit.',
				'pressylo'
			),
			__(
				'After its last day a notice disappears, and its contact data is deleted.',
				'pressylo'
			),
			__(
				'If it costs money, add it to an order with the kind “Notice”.',
				'pressylo'
			),
		],
		keywords: __( 'classified job tender obituary notice', 'pressylo' ),
	},
];

export default getArticles;
