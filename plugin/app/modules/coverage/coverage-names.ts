import type { Tone } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';

export const getStates = (): Array< {
	value: string;
	label: string;
	tone: Tone;
} > => [
	{ value: 'draft', label: __( 'Draft', 'pressylo' ), tone: 'neutral' },
	{
		value: 'published',
		label: __( 'On the website', 'pressylo' ),
		tone: 'success',
	},
	{ value: 'archived', label: __( 'Ended', 'pressylo' ), tone: 'info' },
];
