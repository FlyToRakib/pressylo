/**
 * Names and small rules of photocards.
 */
import { __ } from '@wordpress/i18n';
import type { Design, Photocard, Size } from './photocard-actions';

export const getSizes = (): { value: Size; label: string }[] => [
	{ value: 'square', label: __( 'Square (1080 × 1080)', 'pressylo' ) },
	{ value: 'portrait', label: __( 'Upright (1080 × 1350)', 'pressylo' ) },
	{ value: 'story', label: __( 'Story (1080 × 1920)', 'pressylo' ) },
	{ value: 'wide', label: __( 'Wide (1200 × 630)', 'pressylo' ) },
];

export const getStates = (): {
	value: Photocard[ 'status' ];
	label: string;
	tone: 'neutral' | 'success' | 'warning' | 'danger';
}[] => [
	{ value: 'ready', label: __( 'Ready', 'pressylo' ), tone: 'success' },
	{
		value: 'waiting',
		label: __( 'Not drawn yet', 'pressylo' ),
		tone: 'neutral',
	},
	{
		value: 'outdated',
		label: __( 'Old', 'pressylo' ),
		tone: 'warning',
	},
	{
		value: 'failed',
		label: __( 'Not possible', 'pressylo' ),
		tone: 'danger',
	},
];

/** Which fields a design shows. */
export function usesField( design: Design, field: string ): boolean {
	const people = design === 'quote' || design === 'opinion';
	switch ( field ) {
		case 'photo_id':
			return ! [ 'quote', 'opinion', 'no_photo', 'top_stories' ].includes(
				design
			);
		case 'second_photo_id':
			return design === 'two_photos';
		case 'portrait_id':
		case 'person_name':
		case 'person_role':
			return people;
		case 'number':
		case 'text':
			return design === 'number';
		case 'label':
			return [
				'standard',
				'two_photos',
				'coverage',
				'no_photo',
			].includes( design );
		case 'article_ids':
			return design === 'top_stories';
		default:
			return true;
	}
}
