/**
 * Words of advertising that several screens show.
 */
import type { Choice, Tone } from '@pressylo/ui';
import { __, _x } from '@wordpress/i18n';

export interface State extends Choice {
	tone: Tone;
}

export const getCampaignStates = (): State[] => [
	{ value: 'draft', label: __( 'Draft', 'pressylo' ), tone: 'neutral' },
	{ value: 'running', label: __( 'Running', 'pressylo' ), tone: 'success' },
	{ value: 'paused', label: __( 'Paused', 'pressylo' ), tone: 'warning' },
	{ value: 'ended', label: __( 'Ended', 'pressylo' ), tone: 'info' },
];

export const getReviewStates = (): State[] => [
	{
		value: 'waiting',
		label: __( 'Waits for approval', 'pressylo' ),
		tone: 'warning',
	},
	{ value: 'approved', label: __( 'Approved', 'pressylo' ), tone: 'success' },
	{ value: 'rejected', label: __( 'Rejected', 'pressylo' ), tone: 'danger' },
];

export const getOrderStates = (): State[] => [
	{ value: 'draft', label: __( 'Draft', 'pressylo' ), tone: 'neutral' },
	{
		value: 'confirmed',
		label: __( 'Confirmed', 'pressylo' ),
		tone: 'success',
	},
	{ value: 'cancelled', label: __( 'Cancelled', 'pressylo' ), tone: 'info' },
];

export const getInvoiceStates = (): State[] => [
	{ value: 'issued', label: __( 'Open', 'pressylo' ), tone: 'warning' },
	{ value: 'paid', label: __( 'Paid', 'pressylo' ), tone: 'success' },
	{ value: 'credited', label: __( 'Credited', 'pressylo' ), tone: 'info' },
	{
		value: 'cancelled',
		label: __( 'Cancelled', 'pressylo' ),
		tone: 'neutral',
	},
];

export const getTiers = (): Choice[] => [
	{ value: 'standard', label: __( 'Sold', 'pressylo' ) },
	{ value: 'sponsorship', label: __( 'Sponsorship', 'pressylo' ) },
	{ value: 'network', label: __( 'Ad network', 'pressylo' ) },
	{ value: 'house', label: __( 'Our own ad', 'pressylo' ) },
];

export const getPriceModels = (): Choice[] => [
	{ value: 'fixed', label: __( 'Fixed price', 'pressylo' ) },
	{ value: 'cpm', label: __( 'Per 1,000 views', 'pressylo' ) },
	{ value: 'cpc', label: __( 'Per click', 'pressylo' ) },
];

export const getCreativeTypes = (): Choice[] => [
	{ value: 'image', label: __( 'Picture', 'pressylo' ) },
	{ value: 'text', label: __( 'Text', 'pressylo' ) },
	{ value: 'native', label: __( 'Picture with text', 'pressylo' ) },
	{ value: 'video', label: __( 'Video', 'pressylo' ) },
	{ value: 'network', label: __( 'Ad network', 'pressylo' ) },
];

export const getLineTypes = (): Choice[] => [
	{ value: 'campaign', label: __( 'Ads on the website', 'pressylo' ) },
	{
		value: 'sponsored_article',
		label: __( 'Sponsored article', 'pressylo' ),
	},
	{ value: 'newsletter', label: __( 'Ad in the newsletter', 'pressylo' ) },
	{ value: 'photocard', label: __( 'Sponsor of photocards', 'pressylo' ) },
	{ value: 'notice', label: __( 'Classified or notice', 'pressylo' ) },
	{ value: 'other', label: __( 'Something else', 'pressylo' ) },
];

export const getPaymentMethods = (): Choice[] => [
	{ value: 'bank', label: __( 'Bank transfer', 'pressylo' ) },
	{ value: 'cash', label: __( 'Cash', 'pressylo' ) },
	{ value: 'mobile', label: __( 'Mobile payment', 'pressylo' ) },
	{ value: 'card', label: __( 'Card', 'pressylo' ) },
	{ value: 'cheque', label: __( 'Cheque', 'pressylo' ) },
	{ value: 'other', label: __( 'Something else', 'pressylo' ) },
];

export const getCategories = (): Choice[] => [
	{ value: 'general', label: __( 'Something else', 'pressylo' ) },
	{ value: 'food', label: __( 'Food and drink', 'pressylo' ) },
	{ value: 'retail', label: __( 'Shops', 'pressylo' ) },
	{ value: 'fashion', label: __( 'Fashion and beauty', 'pressylo' ) },
	{ value: 'vehicles', label: __( 'Cars and transport', 'pressylo' ) },
	{ value: 'property', label: __( 'Houses and land', 'pressylo' ) },
	{ value: 'finance', label: __( 'Banks and insurance', 'pressylo' ) },
	{ value: 'telecom', label: __( 'Telephone and internet', 'pressylo' ) },
	{ value: 'technology', label: __( 'Technology', 'pressylo' ) },
	{
		value: 'health',
		label: _x( 'Health', 'section of a newspaper', 'pressylo' ),
	},
	{ value: 'education', label: __( 'Education', 'pressylo' ) },
	{ value: 'travel', label: __( 'Travel', 'pressylo' ) },
	{ value: 'culture', label: __( 'Culture and events', 'pressylo' ) },
	{ value: 'jobs', label: __( 'Jobs', 'pressylo' ) },
	{ value: 'government', label: __( 'Government and offices', 'pressylo' ) },
	{ value: 'politics', label: __( 'Politics', 'pressylo' ) },
	{ value: 'charity', label: __( 'Charity', 'pressylo' ) },
	{ value: 'alcohol', label: __( 'Alcohol', 'pressylo' ) },
	{ value: 'gambling', label: __( 'Gambling', 'pressylo' ) },
	{ value: 'dating', label: __( 'Dating', 'pressylo' ) },
];

export const getDevices = (): Choice[] => [
	{ value: 'phone', label: __( 'Phone', 'pressylo' ) },
	{ value: 'tablet', label: __( 'Tablet', 'pressylo' ) },
	{ value: 'desktop', label: __( 'Computer', 'pressylo' ) },
];

export const getPageKinds = (): Choice[] => [
	{ value: 'front', label: __( 'Front page', 'pressylo' ) },
	{ value: 'section', label: __( 'Sections', 'pressylo' ) },
	{ value: 'topic', label: __( 'Topics', 'pressylo' ) },
	{ value: 'author', label: __( 'Authors', 'pressylo' ) },
	{ value: 'article', label: __( 'Articles', 'pressylo' ) },
	{ value: 'live_blog', label: __( 'Live blogs', 'pressylo' ) },
	{ value: 'coverage', label: __( 'Special coverage', 'pressylo' ) },
	{ value: 'list', label: __( 'Other lists', 'pressylo' ) },
];

/**
 * The words for a value.
 *
 * @param choices All of them.
 * @param value   Which one.
 */
export const getLabel = ( choices: Choice[], value: string ) =>
	choices.find( ( choice ) => choice.value === value )?.label ?? value;
