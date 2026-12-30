import type { HelpArticle } from '@pressylo/app';
import { __ } from '@wordpress/i18n';

const getArticles = (): HelpArticle[] => [
	{
		key: 'connect-telegram',
		title: __( 'Post articles in a Telegram channel', 'pressylo' ),
		permission: 'manage_settings',
		steps: [
			__(
				'Write to @BotFather in Telegram, send "/newbot" and copy the key.',
				'pressylo'
			),
			__(
				'Add the new bot to your channel as an administrator who may post.',
				'pressylo'
			),
			__(
				'Open the settings, then "Social networks". Press "Connect" beside Telegram, enter channel and key.',
				'pressylo'
			),
		],
		keywords: __( 'telegram bot channel token social', 'pressylo' ),
	},
	{
		key: 'connect-facebook',
		title: __( 'Post articles on a Facebook page', 'pressylo' ),
		permission: 'manage_settings',
		steps: [
			__(
				'Make an app at developers.facebook.com with the account that manages your page.',
				'pressylo'
			),
			__(
				'Make a key for the page there, with the right to post. A key made from a long-lived one has no end.',
				'pressylo'
			),
			__(
				'Open the settings, then "Social networks". Press "Connect" beside Facebook, enter number of the page and key.',
				'pressylo'
			),
		],
		keywords: __( 'facebook page meta token app social', 'pressylo' ),
	},
	{
		key: 'social-post-again',
		title: __( 'A post was not sent', 'pressylo' ),
		permission: 'publish_social',
		steps: [
			__(
				'Open "Social networks". Below the state you see what is wrong.',
				'pressylo'
			),
			__(
				'If the network did not answer, look there first. The post may exist already.',
				'pressylo'
			),
			__( 'Press "Try again".', 'pressylo' ),
		],
		keywords: __( 'failed error repeat facebook x linkedin', 'pressylo' ),
	},
];

export default getArticles;
