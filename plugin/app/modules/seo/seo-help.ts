import type { HelpArticle } from '@pressylo/app';
import { __ } from '@wordpress/i18n';

const getArticles = (): HelpArticle[] => [
	{
		key: 'google-news',
		title: __( 'Appear in Google News', 'pressylo' ),
		permission: 'edit_seo',
		steps: [
			__(
				'Open "Search health" and do what the list "Ready for Google News" asks for.',
				'pressylo'
			),
			__(
				'Google finds a newspaper by itself. An application is not needed, and nobody can promise a place.',
				'pressylo'
			),
		],
		keywords: __( 'google news search publisher', 'pressylo' ),
	},
	{
		key: 'old-address',
		title: __( 'Lead an old address to a new one', 'pressylo' ),
		permission: 'manage_redirects',
		steps: [
			__( 'Open "Old addresses" and press "New entry".', 'pressylo' ),
			__(
				'Enter the old address and where readers should go.',
				'pressylo'
			),
			__(
				'Under "Not found" you see addresses that readers look for in vain.',
				'pressylo'
			),
		],
		keywords: __( 'redirect 404 moved link', 'pressylo' ),
	},
	{
		key: 'ai-services',
		title: __( 'Decide what AI services may read', 'pressylo' ),
		permission: 'manage_search_access',
		steps: [
			__( 'Open "Settings", then "Robots and AI services".', 'pressylo' ),
			__(
				'Services that answer questions bring readers. Services that only collect texts for training bring none.',
				'pressylo'
			),
			__( 'Switch off what you do not want, and save.', 'pressylo' ),
		],
		keywords: __( 'chatgpt robots training crawler', 'pressylo' ),
	},
];

export default getArticles;
