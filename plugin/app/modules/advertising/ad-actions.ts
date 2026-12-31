import { type ActionOutput, defineAction, type ListItem } from '@pressylo/data';

export const listAdSlots = defineAction( 'advertising.list_ad_slots', 'GET' );
export const createAdSlot = defineAction(
	'advertising.create_ad_slot',
	'POST'
);
export const updateAdSlot = defineAction(
	'advertising.update_ad_slot',
	'POST'
);
export const listAdvertisers = defineAction(
	'advertising.list_advertisers',
	'GET'
);
export const createAdvertiser = defineAction(
	'advertising.create_advertiser',
	'POST'
);
export const updateAdvertiser = defineAction(
	'advertising.update_advertiser',
	'POST'
);
export const listCampaigns = defineAction(
	'advertising.list_campaigns',
	'GET'
);
export const getCampaign = defineAction( 'advertising.get_campaign', 'GET' );
export const createCampaign = defineAction(
	'advertising.create_campaign',
	'POST'
);
export const updateCampaign = defineAction(
	'advertising.update_campaign',
	'POST'
);
export const startCampaign = defineAction(
	'advertising.start_campaign',
	'POST'
);
export const pauseCampaign = defineAction(
	'advertising.pause_campaign',
	'POST'
);
export const endCampaign = defineAction( 'advertising.end_campaign', 'POST' );
export const listCreatives = defineAction(
	'advertising.list_creatives',
	'GET'
);
export const submitCreative = defineAction(
	'advertising.submit_creative',
	'POST'
);
export const updateCreative = defineAction(
	'advertising.update_creative',
	'POST'
);
export const approveCreative = defineAction(
	'advertising.approve_creative',
	'POST'
);
export const rejectCreative = defineAction(
	'advertising.reject_creative',
	'POST'
);
export const listAdOrders = defineAction( 'advertising.list_ad_orders', 'GET' );
export const getAdOrder = defineAction( 'advertising.get_ad_order', 'GET' );
export const createAdOrder = defineAction(
	'advertising.create_ad_order',
	'POST'
);
export const updateAdOrder = defineAction(
	'advertising.update_ad_order',
	'POST'
);
export const cancelAdOrder = defineAction(
	'advertising.cancel_ad_order',
	'POST'
);
export const listInvoices = defineAction( 'advertising.list_invoices', 'GET' );
export const getInvoice = defineAction( 'advertising.get_invoice', 'GET' );
export const issueInvoice = defineAction( 'advertising.issue_invoice', 'POST' );
export const sendInvoice = defineAction( 'advertising.send_invoice', 'POST' );
export const recordAdPayment = defineAction(
	'advertising.record_ad_payment',
	'POST'
);
export const cancelInvoice = defineAction(
	'advertising.cancel_invoice',
	'POST'
);
export const creditInvoice = defineAction(
	'advertising.credit_invoice',
	'POST'
);
export const getAdNetworks = defineAction(
	'advertising.get_ad_networks',
	'GET'
);
export const updateAdNetwork = defineAction(
	'advertising.update_ad_network',
	'POST'
);
export const updateAdsTxt = defineAction(
	'advertising.update_ads_txt',
	'POST'
);
export const getAdReport = defineAction( 'advertising.get_ad_report', 'GET' );
export const getAdIncome = defineAction( 'advertising.get_ad_income', 'GET' );
export const getAdAvailability = defineAction(
	'advertising.get_ad_availability',
	'GET'
);
export const getRateCard = defineAction( 'advertising.get_rate_card', 'GET' );

export type AdSlot =
	ActionOutput< 'advertising.list_ad_slots' >[ 'slots' ][ number ];
export type Advertiser = ListItem< 'advertising.list_advertisers' >;
export type Campaign = ActionOutput< 'advertising.get_campaign' >;
export type Creative = ListItem< 'advertising.list_creatives' >;
export type AdOrder = ActionOutput< 'advertising.get_ad_order' >;
export type Invoice = ActionOutput< 'advertising.get_invoice' >;
export type Availability = ActionOutput< 'advertising.get_ad_availability' >;
export type RateCard = ActionOutput< 'advertising.get_rate_card' >;
export type AdNetworkFacts = ActionOutput< 'advertising.get_ad_networks' >;
