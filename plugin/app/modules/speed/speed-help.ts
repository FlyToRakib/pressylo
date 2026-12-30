import type { HelpArticle } from '@pressylo/app';
import { __ } from '@wordpress/i18n';

const getArticles = (): HelpArticle[] => [
	{
		key: 'connect-cloudflare',
		title: __( 'Make the website faster with Cloudflare', 'pressylo' ),
		permission: 'manage_cache',
		steps: [
			__(
				'Your domain must already run through Cloudflare. Your hosting company can set this up.',
				'pressylo'
			),
			__(
				'Open "Speed" and press "Make a key". Give the key the three rights that are named there.',
				'pressylo'
			),
			__( 'Paste the key and press "Connect".', 'pressylo' ),
			__( 'Press "Test" to see whether pages are kept.', 'pressylo' ),
		],
		keywords: __( 'cache cdn slow fast speed network', 'pressylo' ),
	},
	{
		key: 'old-page',
		title: __( 'Readers still see an old page', 'pressylo' ),
		permission: 'manage_cache',
		steps: [
			__(
				'Open "Speed", enter the address of the page and press "Clear".',
				'pressylo'
			),
			__(
				'If many pages are old, leave the address empty. Then every page is made again.',
				'pressylo'
			),
		],
		keywords: __( 'cache purge clear refresh', 'pressylo' ),
	},
];

export default getArticles;
