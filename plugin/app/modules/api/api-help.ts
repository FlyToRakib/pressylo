import type { HelpArticle } from '@pressylo/app';
import { __ } from '@wordpress/i18n';

const getArticles = (): HelpArticle[] => [
	{
		key: 'api-key',
		title: __( 'Connect another program', 'pressylo' ),
		permission: 'manage_api',
		steps: [
			__( 'Open "API and webhooks" and press "New key".', 'pressylo' ),
			__(
				'Choose only what the program needs. It never has more rights than you.',
				'pressylo'
			),
			__(
				'Copy the key at once and paste it into the other program. It is shown only once.',
				'pressylo'
			),
		],
		keywords: __( 'api key zapier make n8n token connect', 'pressylo' ),
	},
	{
		key: 'webhook',
		title: __( 'Tell another program what happens', 'pressylo' ),
		permission: 'manage_api',
		steps: [
			__(
				'In the other program, begin with "Webhook" and copy the address it shows.',
				'pressylo'
			),
			__(
				'Press "New webhook", paste the address and choose the events.',
				'pressylo'
			),
			__( 'Open the webhook and press "Send test".', 'pressylo' ),
			__(
				'A message that does not arrive is tried again for one day. After many failures the webhook is switched off, and you are told.',
				'pressylo'
			),
		],
		keywords: __( 'webhook zapier make n8n event notify', 'pressylo' ),
	},
];

export default getArticles;
