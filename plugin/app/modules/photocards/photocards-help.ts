import type { HelpArticle } from '@pressylo/app';
import { __ } from '@wordpress/i18n';

const getArticles = (): HelpArticle[] => [
	{
		key: 'make-photocard',
		title: __( 'Make a photocard for social networks', 'pressylo' ),
		permission: 'create_photocards',
		steps: [
			__(
				'Open "Photocards". A new article has a card already.',
				'pressylo'
			),
			__(
				'Press "New photocard" for another size or another template.',
				'pressylo'
			),
			__(
				'Open the card to change its words. You see the picture at once. The article does not change.',
				'pressylo'
			),
			__(
				'Press "Download", then "Copy the text" for your post.',
				'pressylo'
			),
		],
		keywords: __(
			'facebook instagram picture image card share post quote breaking',
			'pressylo'
		),
	},
];

export default getArticles;
