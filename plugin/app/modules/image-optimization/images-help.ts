import type { HelpArticle } from '@pressylo/app';
import { __ } from '@wordpress/i18n';

const getArticles = (): HelpArticle[] => [
	{
		key: 'optimize-images',
		title: __( 'Make images load faster', 'pressylo' ),
		permission: 'manage_settings',
		steps: [
			__(
				'New images are optimized by themselves. You need to do nothing.',
				'pressylo'
			),
			__(
				'For images from before, open "Settings", "Image optimization" and press "Start". You may close the page: the work goes on.',
				'pressylo'
			),
			__(
				'Press "Pause" when the server is busy. Later it goes on where it stopped.',
				'pressylo'
			),
		],
		keywords: __( 'picture photo webp slow compress old', 'pressylo' ),
	},
];

export default getArticles;
