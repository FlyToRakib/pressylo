import type { HelpArticle } from '@pressylo/app';
import { __ } from '@wordpress/i18n';

const getArticles = (): HelpArticle[] => [
	{
		key: 'add-person',
		title: __( 'Add a person', 'pressylo' ),
		permission: 'manage_people',
		steps: [
			__( 'Press "Add a person".', 'pressylo' ),
			__(
				'Write the name and the email address, and choose a role.',
				'pressylo'
			),
			__(
				'The person gets an email with a link and chooses a password. Nobody else knows it.',
				'pressylo'
			),
		],
		keywords: __( 'invitation account reporter', 'pressylo' ),
	},
	{
		key: 'person-leaves',
		title: __( 'Somebody leaves the newspaper', 'pressylo' ),
		permission: 'manage_people',
		steps: [
			__( 'Open the person and press "Block the account".', 'pressylo' ),
			__(
				'The person is signed out everywhere at once. The articles and the byline stay.',
				'pressylo'
			),
		],
	},
	{
		key: 'lost-phone',
		title: __( 'Somebody has lost the phone with the codes', 'pressylo' ),
		permission: 'manage_people',
		steps: [
			__( 'Make sure that it is really this person.', 'pressylo' ),
			__(
				'Open the person and press "Remove the second step".',
				'pressylo'
			),
			__(
				'At the next sign-in the person sets up a new one.',
				'pressylo'
			),
		],
	},
];
export default getArticles;
