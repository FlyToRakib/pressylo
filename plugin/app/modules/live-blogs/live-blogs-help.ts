import type { HelpArticle } from '@pressylo/app';
import { __ } from '@wordpress/i18n';

const getArticles = (): HelpArticle[] => [
	{
		key: 'live-blog',
		title: __( 'Report live about an event', 'pressylo' ),
		permission: 'manage_live_blogs',
		steps: [
			__(
				'Write an article, choose the format "Live blog" and publish it.',
				'pressylo'
			),
			__( 'Open it under "Live blogs".', 'pressylo' ),
			__(
				'Write what is happening and press "Publish". Readers have it within seconds.',
				'pressylo'
			),
			__( 'Press "End" when the event is over.', 'pressylo' ),
		],
		keywords: __( 'ticker minute election match', 'pressylo' ),
	},
];

export default getArticles;
