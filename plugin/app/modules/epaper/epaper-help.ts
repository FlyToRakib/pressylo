import type { HelpArticle } from '@pressylo/app';
import { __ } from '@wordpress/i18n';

const getArticles = (): HelpArticle[] => [
	{
		key: 'publish-the-epaper',
		title: __( 'Show the printed newspaper', 'pressylo' ),
		permission: 'manage_epaper',
		steps: [
			__(
				'Press “New edition”, choose the day and the PDF of the newspaper.',
				'pressylo'
			),
			__(
				'The pages are made from the PDF. If your server cannot do that, add each page as a picture. Readers can still open the PDF.',
				'pressylo'
			),
			__(
				'Give pages a name if you like, for example “Sport”, and press “Publish”.',
				'pressylo'
			),
		],
		keywords: __( 'print pdf pages archive e-paper', 'pressylo' ),
	},
];

export default getArticles;
