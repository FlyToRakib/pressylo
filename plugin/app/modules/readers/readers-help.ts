import type { HelpArticle } from '@pressylo/app';
import { __ } from '@wordpress/i18n';

const getArticles = (): HelpArticle[] => [
	{
		key: 'open-registration',
		title: __( 'Let readers make an account', 'pressylo' ),
		permission: 'manage_readers',
		steps: [
			__(
				'Open "Reader accounts". If nobody can register, a notice at the top leads to the switch in WordPress.',
				'pressylo'
			),
			__(
				'Readers find their page behind the small person at the top of the website.',
				'pressylo'
			),
			__(
				'Accounts that nobody confirms are deleted after seven days.',
				'pressylo'
			),
		],
		keywords: __( 'register sign up members subscribers', 'pressylo' ),
	},
	{
		key: 'block-reader',
		title: __( 'Block or delete a reader', 'pressylo' ),
		permission: 'manage_readers',
		steps: [
			__(
				'"Block" signs the person out everywhere at once. You can undo it.',
				'pressylo'
			),
			__(
				'"Delete" removes the account and everything the person saved, for ever.',
				'pressylo'
			),
		],
		keywords: __( 'ban remove account spam privacy', 'pressylo' ),
	},
];

export default getArticles;
