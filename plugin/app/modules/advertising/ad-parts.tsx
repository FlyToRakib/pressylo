/**
 * Small parts of the advertising screens.
 */
import { DateField, type Found, SearchChoice } from '@pressylo/app';
import { formatNumber, useAction } from '@pressylo/data';
import { Badge, NumberField } from '@pressylo/ui';
import { __, sprintf } from '@wordpress/i18n';
import { useState } from 'react';
import { listAdSlots, listAdvertisers } from './ad-actions';
import type { State } from './ad-names';

const DAY = 86_400_000;

export const StateBadge = ( {
	states,
	value,
}: {
	states: State[];
	value: string;
} ) => {
	const state = states.find( ( one ) => one.value === value );
	return <Badge tone={ state?.tone ?? 'neutral' }>{ state?.label }</Badge>;
};

/**
 * Money as people read it.
 *
 * @param amount   Hundredths.
 * @param currency E.g. "USD".
 */
export const formatMoney = ( amount: number, currency: string ) =>
	`${ formatNumber( amount / 100, 2 ) } ${ currency }`;

/** All places for ads, with the currency of the prices. */
export function useAdSlots() {
	const places = useAction( listAdSlots, {} );
	return {
		places,
		slots: places.data?.slots ?? [],
		currency: places.data?.currency ?? '',
	};
}

/** The server counts hundredths, people write whole amounts. */
export const MoneyField = ( {
	amount,
	onChange,
	...props
}: {
	label: string;
	isLabelHidden?: boolean;
	help?: string;
	error?: string | undefined;
	amount: number;
	/** Usually none is below zero. */
	minValue?: number;
	unit: string;
	onChange: ( amount: number ) => void;
} ) => (
	<NumberField
		minValue={ 0 }
		{ ...props }
		value={ amount / 100 }
		onChange={ ( value ) => onChange( Math.round( value * 100 ) ) }
	/>
);

export function AdvertiserChoice( {
	error,
	...props
}: {
	label: string;
	help?: string;
	isRequired?: boolean;
	chosen: Found[];
	error?: string | undefined;
	onChange: ( chosen: Found[] ) => void;
} ) {
	const [ text, setText ] = useState( '' );
	const found = useAction(
		listAdvertisers,
		{ filter: { search: text, is_active: true } },
		{ isEnabled: text.length > 1, keepsOld: true }
	);
	return (
		<div>
			<SearchChoice
				{ ...props }
				onSearch={ setText }
				found={ ( found.data?.items ?? [] ).map(
					( { id, name, contact_name: note } ) => ( {
						id,
						name,
						note,
					} )
				) }
				isSearching={ found.isFetching }
				error={ found.error }
			/>
			{ error && (
				<p className="mt-1 text-[13px] font-medium text-danger">
					{ error }
				</p>
			) }
		</div>
	);
}

/**
 * A day some days later, or earlier.
 *
 * @param day  E.g. "2027-01-05".
 * @param days How many. Below zero for earlier.
 */
export const shiftDay = ( day: string, days: number ) =>
	new Date( Date.parse( `${ day }T00:00Z` ) + days * DAY )
		.toISOString()
		.slice( 0, 10 );

export const PeriodFields = ( {
	from,
	until,
	onChange,
}: {
	from: string;
	until: string;
	onChange: ( changes: { from?: string; until?: string } ) => void;
} ) => (
	<div className="flex flex-[1_1_22rem] flex-wrap gap-3 print:hidden">
		<div className="min-w-0 flex-[1_1_10rem] sm:max-w-52">
			<DateField
				label={ __( 'From', 'pressylo' ) }
				value={ from }
				onChange={ ( day ) => day && onChange( { from: day } ) }
			/>
		</div>
		<div className="min-w-0 flex-[1_1_10rem] sm:max-w-52">
			<DateField
				label={ __( 'Until', 'pressylo' ) }
				value={ until }
				onChange={ ( day ) => day && onChange( { until: day } ) }
			/>
		</div>
	</div>
);

/** How much of the goal was delivered. */
export const Progress = ( { percent }: { percent: number | null } ) =>
	percent === null ? (
		<>–</>
	) : (
		<span className="inline-flex items-center gap-2">
			<progress
				value={ Math.min( 100, percent ) }
				max={ 100 }
				aria-label={ __( 'Delivered', 'pressylo' ) }
				className="h-1.5 w-20 accent-accent"
			/>
			{ sprintf(
				/* translators: %s: number. */
				__( '%s%%', 'pressylo' ),
				formatNumber( percent )
			) }
		</span>
	);
