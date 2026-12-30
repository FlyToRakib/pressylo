import type { HelpArticle } from '@pressylo/app';
import { __ } from '@wordpress/i18n';

const getArticles = (): HelpArticle[] => [
	{
		key: 'guest-author',
		title: __( 'Somebody without an account writes for us', 'pressylo' ),
		permission: 'manage_authors',
		steps: [
			__( 'Press "New author" and write the name.', 'pressylo' ),
			__( 'Choose this author in the article.', 'pressylo' ),
			__(
				'A guest cannot sign in. If the person joins the newspaper later, connect the account here. All articles stay with the author.',
				'pressylo'
			),
		],
		keywords: __( 'guest byline columnist', 'pressylo' ),
	},
	{
		key: 'double-author',
		title: __( 'One author is in the list twice', 'pressylo' ),
		permission: 'manage_authors',
		steps: [
			__(
				'Open the profile that should go away and press "Merge with another".',
				'pressylo'
			),
			__(
				'Choose the profile that stays. It gets all articles.',
				'pressylo'
			),
		],
	},
];

export default getArticles;
