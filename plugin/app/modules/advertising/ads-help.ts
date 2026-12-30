import type { HelpArticle } from '@pressylo/app';
import { __ } from '@wordpress/i18n';

const getArticles = (): HelpArticle[] => [
	{
		key: 'sell-an-ad',
		title: __( 'Sell an ad and show it', 'pressylo' ),
		permission: 'manage_own_orders',
		steps: [
			__( 'Add the company under "Advertisers".', 'pressylo' ),
			__(
				'Look under "Free places" what is still free in these days.',
				'pressylo'
			),
			__(
				'Create a campaign, choose its places and days, and add the ad.',
				'pressylo'
			),
			__(
				'Somebody approves the ad. Then press "Start" in the campaign.',
				'pressylo'
			),
		],
		keywords: __( 'banner campaign advertiser picture', 'pressylo' ),
	},
	{
		key: 'write-an-invoice',
		title: __( 'Write an invoice', 'pressylo' ),
		permission: 'manage_ad_money',
		steps: [
			__(
				'Create an order for the advertiser and add a line for each thing that is sold.',
				'pressylo'
			),
			__( 'Press "Confirm", then "Write an invoice".', 'pressylo' ),
			__(
				'Send it, or print it. Press "Payment" when the money is there.',
				'pressylo'
			),
		],
		keywords: __( 'bill payment tax order credit', 'pressylo' ),
	},
	{
		key: 'ad-networks',
		title: __( 'Show ads of Google', 'pressylo' ),
		permission: 'manage_ad_networks',
		steps: [
			__(
				'Open "Places for ads", then "Ad networks", and enter the number of your account.',
				'pressylo'
			),
			__(
				'Create a campaign of the kind "Ad network" and choose its places.',
				'pressylo'
			),
			__(
				'Add an ad of the kind "Ad network" with the number from Google, and start the campaign.',
				'pressylo'
			),
		],
		keywords: __( 'adsense ad manager doubleclick', 'pressylo' ),
	},
];

export default getArticles;
