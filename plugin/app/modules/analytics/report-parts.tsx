/**
 * Parts that several reports share.
 */
import { useListState } from '@pressylo/app';
import { can, formatDayPart, formatNumber, getToday } from '@pressylo/data';
import {
	Button,
	Card,
	DayChart,
	getButtonClasses,
	Notice,
	Table,
} from '@pressylo/ui';
import { Link } from '@tanstack/react-router';
import { __, sprintf } from '@wordpress/i18n';
import type { ReactNode } from 'react';
import { PeriodFields, shiftDay } from '../advertising/ad-parts';
import type { Line, Source } from './analytics-actions';

const MINUTE = 60;
const MOST_DAYS = 400;

/** E.g. "2:05" for 125 seconds. */
export const formatSeconds = ( seconds: number ) =>
	`${ formatNumber( Math.floor( seconds / MINUTE ) ) }:${ [
		...String( seconds % MINUTE ).padStart( 2, '0' ),
	]
		.map( ( digit ) => formatNumber( Number( digit ) ) )
		.join( '' ) }`;

export const formatPercent = ( part: number ) =>
	sprintf(
		/* translators: %s: number. */
		__( '%s%%', 'pressylo' ),
		formatNumber( part )
	);

/** First and last day of a report, kept in the address. */
export function usePeriod( days: number ) {
	const { state, change } = useListState();
	const today = getToday();
	const from = state.from ?? shiftDay( today, 1 - days );
	const until = state.until ?? today;
	const choose = ( count: number ) =>
		change( { from: shiftDay( today, 1 - count ), until: today } );
	return {
		from,
		until,
		isRight: from <= until && shiftDay( from, MOST_DAYS ) >= until,
		fields: (
			<div className="mb-4 flex flex-wrap items-end gap-3 print:hidden">
				<PeriodFields
					from={ from }
					until={ until }
					onChange={ ( days_ ) => change( days_ ) }
				/>
				<div className="flex flex-wrap gap-2">
					{ [ 1, 7, 30, 90 ].map( ( count ) => (
						<Button key={ count } onPress={ () => choose( count ) }>
							{ count === 1
								? __( 'Today', 'pressylo' )
								: sprintf(
										/* translators: %s: number of days. */
										__( '%s days', 'pressylo' ),
										formatNumber( count )
									) }
						</Button>
					) ) }
				</div>
			</div>
		),
		warning: (
			<Notice tone="warning">
				{ __(
					'Choose a last day after the first one, at most 400 days later.',
					'pressylo'
				) }
			</Notice>
		),
	};
}

/** Why there are no numbers, or that they are only nearly right. */
export function CountingNotice( {
	isCounting,
	isEstimate,
}: {
	isCounting: boolean;
	isEstimate: boolean;
} ) {
	if ( ! isCounting ) {
		return (
			<Notice
				tone="warning"
				action={
					can( 'manage_settings' ) && (
						<Link
							to="/settings/$page"
							params={ { page: 'counting' } as never }
							className={ getButtonClasses() }
						>
							{ __( 'Open the settings', 'pressylo' ) }
						</Link>
					)
				}
			>
				{ __(
					'Visits are not counted. "Most read" on the website shows the newest articles.',
					'pressylo'
				) }
			</Notice>
		);
	}
	return isEstimate ? (
		<Notice>
			{ __(
				'Only a part of the visits is counted, so these numbers are estimates.',
				'pressylo'
			) }
		</Notice>
	) : null;
}

/** Every day between two days, also those without a visit. */
export function fillDays< Day extends { key: string } >(
	from: string,
	until: string,
	days: Day[],
	empty: Omit< Day, 'key' >
) {
	const found = new Map( days.map( ( day ) => [ day.key, day ] ) );
	const all: Day[] = [];
	for ( let day = from; day <= until; day = shiftDay( day, 1 ) ) {
		all.push( found.get( day ) ?? ( { ...empty, key: day } as Day ) );
	}
	return all;
}

/** Views of each day as a picture. The same numbers stand in the table. */
export const ViewChart = ( {
	from,
	until,
	days,
}: {
	from: string;
	until: string;
	days: Line[];
} ) => (
	<DayChart
		days={ fillDays( from, until, days, {
			label: '',
			views: 0,
			visits: 0,
			average_seconds: 0,
			average_depth: 0,
			phone_percent: 0,
		} ).map( ( { key, views } ) => ( {
			label: formatDayPart( key, 'full' ),
			value: views,
			text: formatNumber( views ),
		} ) ) }
	/>
);

export function LineTable( {
	title,
	lines,
	hasDepth = false,
	action,
	renderLabel = ( { label } ) => label,
}: {
	title: string;
	lines: Line[];
	hasDepth?: boolean;
	action?: ReactNode;
	renderLabel?: ( line: Line ) => ReactNode;
} ) {
	return lines.length ? (
		<Card title={ title } action={ action } isFlush>
			<Table
				label={ title }
				items={ lines }
				getKey={ ( { key } ) => key }
				columns={ [
					{
						key: 'label',
						label: title,
						isTitle: true,
						render: renderLabel,
					},
					{
						key: 'views',
						label: __( 'Views', 'pressylo' ),
						isNumber: true,
						render: ( { views } ) => formatNumber( views ),
					},
					{
						key: 'average_seconds',
						label: __( 'Reading time', 'pressylo' ),
						isNumber: true,
						render: ( { average_seconds: seconds } ) =>
							formatSeconds( seconds ),
					},
					...( hasDepth
						? [
								{
									key: 'average_depth',
									label: __( 'Read of the text', 'pressylo' ),
									isNumber: true,
									render: ( {
										average_depth: depth,
									}: Line ) => formatPercent( depth ),
								},
							]
						: [] ),
				] }
			/>
		</Card>
	) : null;
}

export function SourceTable( { sources }: { sources: Source[] } ) {
	const title = __( 'Where readers came from', 'pressylo' );
	return sources.length ? (
		<Card title={ title } isFlush>
			<Table
				label={ title }
				items={ sources }
				getKey={ ( { key } ) => key }
				columns={ [
					{
						key: 'label',
						label: __( 'Source', 'pressylo' ),
						isTitle: true,
						render: ( { label } ) => label,
					},
					{
						key: 'views',
						label: __( 'Visits', 'pressylo' ),
						isNumber: true,
						render: ( { views } ) => formatNumber( views ),
					},
				] }
			/>
		</Card>
	) : null;
}
