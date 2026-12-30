import { __ } from '@wordpress/i18n';
import type { SocialPost } from './social-actions';

export const getStates = (): {
	value: SocialPost[ 'status' ];
	label: string;
	tone: 'neutral' | 'success' | 'warning' | 'danger';
}[] => [
	{ value: 'waiting', label: __( 'Planned', 'pressylo' ), tone: 'neutral' },
	{
		value: 'sending',
		label: __( 'Being sent', 'pressylo' ),
		tone: 'neutral',
	},
	{ value: 'sent', label: __( 'Posted', 'pressylo' ), tone: 'success' },
	{ value: 'failed', label: __( 'Not posted', 'pressylo' ), tone: 'danger' },
	{
		value: 'canceled',
		label: __( 'Stopped', 'pressylo' ),
		tone: 'neutral',
	},
	{
		value: 'removed',
		label: __( 'Taken away', 'pressylo' ),
		tone: 'neutral',
	},
];

export const getImages = () => [
	{
		value: 'card' as const,
		label: __( 'Photocard, or the photo', 'pressylo' ),
	},
	{ value: 'photo' as const, label: __( 'Photo', 'pressylo' ) },
	{
		value: 'link' as const,
		label: __( 'Only the link with its preview', 'pressylo' ),
	},
];
