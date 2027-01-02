import type { HelpArticle } from '@pressylo/app';
import { __ } from '@wordpress/i18n';

const getArticles = (): HelpArticle[] => [
	{
		key: 'arrange-front-page',
		title: __( 'Put an article at the top of the front page', 'pressylo' ),
		permission: 'manage_front_page',
		steps: [
			__( 'Open "Front page" and find "Lead story".', 'pressylo' ),
			__(
				'Press "Choose an article" and type a few words of its headline.',
				'pressylo'
			),
			__( 'Press "Look at it" to see the page.', 'pressylo' ),
			__(
				'Press "Publish". Before that, readers see the old page.',
				'pressylo'
			),
		],
		keywords: __( 'lead main story homepage planner', 'pressylo' ),
	},
	{
		key: 'breaking-news',
		title: __( 'Tell readers that something is happening', 'pressylo' ),
		permission: 'manage_breaking_bar',
		steps: [
			__( 'Open "Breaking bar" and press "Add a message".', 'pressylo' ),
			__(
				'Choose an article or write a short text, and say how long it stays.',
				'pressylo'
			),
			__(
				'Under "How the bar moves", choose whether messages slide, scroll or stand still.',
				'pressylo'
			),
			__( 'Press "Save". The bar is above every page.', 'pressylo' ),
		],
		keywords: __(
			'alert urgent ticker marquee carousel scroll slide',
			'pressylo'
		),
	},
];

export default getArticles;
