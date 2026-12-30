import type { HelpArticle } from '@pressylo/app';
import { __ } from '@wordpress/i18n';

const getArticles = (): HelpArticle[] => [
	{
		key: 'make-a-poll',
		title: __( 'Ask your readers', 'pressylo' ),
		permission: 'manage_polls',
		steps: [
			__(
				'Press “New poll”, write the question and the answers, and save.',
				'pressylo'
			),
			__(
				'Press “Publish”. From now on readers can vote, each once a day at most.',
				'pressylo'
			),
			__(
				'The newest open poll stands beside your articles. To show one inside of an article, add the block “Poll”.',
				'pressylo'
			),
		],
		keywords: __( 'vote survey question opinion', 'pressylo' ),
	},
];

export default getArticles;
