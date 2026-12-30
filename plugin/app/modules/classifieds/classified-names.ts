import type { Tone } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';

export const getCategories = () => [
	{ value: 'jobs', label: __( 'Jobs', 'pressylo' ) },
	{ value: 'property', label: __( 'Property', 'pressylo' ) },
	{ value: 'tenders', label: __( 'Tenders', 'pressylo' ) },
	{ value: 'notices', label: __( 'Public notices', 'pressylo' ) },
	{ value: 'obituaries', label: __( 'Obituaries', 'pressylo' ) },
	{ value: 'other', label: __( 'Other notices', 'pressylo' ) },
];

export const getStates = (): Array< {
	value: string;
	label: string;
	tone: Tone;
} > => [
	{
		value: 'waiting',
		label: __( 'Waits for approval', 'pressylo' ),
		tone: 'warning',
	},
	{
		value: 'published',
		label: __( 'Approved', 'pressylo' ),
		tone: 'success',
	},
	{ value: 'ended', label: __( 'Ended', 'pressylo' ), tone: 'neutral' },
];
