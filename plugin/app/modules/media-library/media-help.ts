import type { HelpArticle } from '@pressylo/app';
import { __ } from '@wordpress/i18n';

const getArticles = (): HelpArticle[] => [
	{
		key: 'good-picture',
		title: __( 'What a good picture needs', 'pressylo' ),
		steps: [
			__(
				'A description says what can be seen. People who cannot see the picture hear it.',
				'pressylo'
			),
			__(
				'The credit names who made it. It stands below the picture.',
				'pressylo'
			),
			__(
				'The licence says whether we may use it, and until when. We tell you before it ends.',
				'pressylo'
			),
			__(
				'The focal point is the most important spot. It stays visible when the picture is cut for a phone.',
				'pressylo'
			),
		],
		keywords: __( 'photo image alt copyright', 'pressylo' ),
	},
	{
		key: 'delete-picture',
		title: __( 'A picture cannot be deleted', 'pressylo' ),
		steps: [
			__(
				'It is used in an article. Open the picture and look at "Used in".',
				'pressylo'
			),
			__( 'Take it out there, then delete it.', 'pressylo' ),
		],
	},
];

export default getArticles;
