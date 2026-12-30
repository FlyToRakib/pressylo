import { type ActionOutput, defineAction } from '@pressylo/data';

export const listApiKeys = defineAction( 'api.list_api_keys', 'GET' );
export const createApiKey = defineAction( 'api.create_api_key', 'POST' );
export const revokeApiKey = defineAction( 'api.revoke_api_key', 'POST' );
export const listApiActions = defineAction( 'api.list_api_actions', 'GET' );
export const listWebhooks = defineAction( 'api.list_webhooks', 'GET' );
export const createWebhook = defineAction( 'api.create_webhook', 'POST' );
export const updateWebhook = defineAction( 'api.update_webhook', 'POST' );
export const renewWebhookSecret = defineAction(
	'api.renew_webhook_secret',
	'POST'
);
export const deleteWebhook = defineAction( 'api.delete_webhook', 'POST' );
export const testWebhook = defineAction( 'api.test_webhook', 'POST' );
export const listDeliveries = defineAction(
	'api.list_webhook_deliveries',
	'GET'
);
export const resendDelivery = defineAction(
	'api.resend_webhook_delivery',
	'POST'
);

export type KnownKeys = ActionOutput< 'api.list_api_keys' >;
export type ApiKey = KnownKeys[ 'keys' ][ number ];
export type KnownWebhooks = ActionOutput< 'api.list_webhooks' >;
export type Webhook = KnownWebhooks[ 'webhooks' ][ number ];
export type Delivery =
	ActionOutput< 'api.list_webhook_deliveries' >[ 'items' ][ number ];
