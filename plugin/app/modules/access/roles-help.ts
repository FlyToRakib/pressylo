import type { HelpArticle } from '@pressylo/app';
import { __ } from '@wordpress/i18n';

const getArticles = (): HelpArticle[] => [
	{
		key: 'own-role',
		title: __( 'Make a role of your own', 'pressylo' ),
		permission: 'manage_roles',
		steps: [
			__(
				'Open the role that is most like it and press "Copy".',
				'pressylo'
			),
			__( 'Give it a name and choose what it allows.', 'pressylo' ),
			__(
				'Open a person and give the new role. It works at once.',
				'pressylo'
			),
		],
		keywords: __( 'permission rights access', 'pressylo' ),
	},
];
export default getArticles;
