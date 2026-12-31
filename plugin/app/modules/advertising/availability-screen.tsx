/**
 * Which campaign holds which place, and what is still free: places down,
 * days across.
 */
import { Loaded, useListState } from '@pressylo/app';
import {
	formatDate,
	formatDayPart,
	formatNumber,
	getToday,
	useAction,
} from '@pressylo/data';
import { Badge, Card, joinClasses, Notice, PageHeader } from '@pressylo/ui';
import { Link } from '@tanstack/react-router';
import { __, sprintf } from '@wordpress/i18n';
import {
	type AdSlot,
	type Availability,
	getAdAvailability,
} from './ad-actions';
import { getCampaignStates } from './ad-names';
import { PeriodFields, shiftDay, StateBadge, useAdSlots } from './ad-parts';

const DAYS_SHOWN = 30;

type Booking = Availability[ 'bookings' ][ number ];
type Room = Availability[ 'rooms' ][ number ];

/**
 * All days of a time.
 *
 * @param from  First day.
 * @param until Last day.
 */
function listDays( from: string, until: string ) {
	const days: string[] = [];
	for ( let day = from; day <= until; day = shiftDay( day, 1 ) ) {
		days.push( day );
	}
	return days;
}

/** One day of one place. */
function Cell( {
	day,
	bookings,
	isOverbooked,
}: {
	day: string;
	bookings: Booking[];
	isOverbooked: boolean;
} ) {
	const count = bookings.filter(
		( { first_day: first, last_day: last } ) => first <= day && day <= last
	).length;
	const words = [
		isOverbooked && __( 'too much sold', 'pressylo' ),
		count
			? sprintf(
					/* translators: %s: number of campaigns on one day. */
					__( 'sold: %s', 'pressylo' ),
					formatNumber( count )
				)
			: __( 'free', 'pressylo' ),
	]
		.filter( Boolean )
		.join( ', ' );
	return (
		<td
			title={ words }
			className={ joinClasses(
				'h-9 min-w-9 border-s border-t border-line text-center text-[13px]',
				isOverbooked && 'bg-danger-subtle font-bold text-danger',
				! isOverbooked &&
					count > 0 &&
					'bg-accent-subtle font-semibold text-accent-text'
			) }
		>
			<span aria-hidden>
				{ isOverbooked && '!' }
				{ count > 0 && formatNumber( count ) }
			</span>
			<span className="sr-only">{ words }</span>
		</td>
	);
}

function PlaceCalendar( {
	slots,
	days,
	bookings,
	rooms,
}: {
	slots: AdSlot[];
	days: string[];
	bookings: Map< string, Booking[] >;
	rooms: Map< string, Room >;
} ) {
	return (
		<Card title={ __( 'Calendar', 'pressylo' ) } isFlush>
			{ /* A wide table scrolls by itself, also with the keyboard. */ }
			<div
				role="region"
				aria-label={ __( 'Calendar', 'pressylo' ) }
				tabIndex={ 0 }
				className="relative overflow-x-auto"
			>
				<table className="border-collapse">
					<thead>
						<tr>
							<th
								scope="col"
								className="sticky start-0 z-1 min-w-32 bg-card px-4 py-2 text-start text-[13px] font-medium text-muted"
							>
								{ __( 'Place', 'pressylo' ) }
							</th>
							{ days.map( ( day ) => (
								<th
									key={ day }
									scope="col"
									title={ formatDate( day ) }
									className="border-s border-line px-1 text-[13px] font-medium text-muted"
								>
									<span aria-hidden>
										{ formatDayPart( day, 'day' ) }
									</span>
									<span className="sr-only">
										{ formatDate( day ) }
									</span>
								</th>
							) ) }
						</tr>
					</thead>
					<tbody>
						{ slots.map( ( { key, name } ) => (
							<tr key={ key }>
								<th
									scope="row"
									className="sticky start-0 z-1 max-w-48 min-w-32 border-t border-line bg-card px-4 text-start text-[13px] font-semibold"
								>
									{ name }
								</th>
								{ days.map( ( day ) => (
									<Cell
										key={ day }
										day={ day }
										bookings={ bookings.get( key ) ?? [] }
										isOverbooked={ Boolean(
											rooms
												.get( key )
												?.overbooked_days.includes(
													day
												)
										) }
									/>
								) ) }
							</tr>
						) ) }
					</tbody>
				</table>
			</div>
		</Card>
	);
}

const BookingLine = ( { booking }: { booking: Booking } ) => (
	<li className="flex flex-wrap items-center gap-x-3">
		<Link
			to={ `/ads/campaigns/${ booking.campaign_id }` }
			className="inline-flex min-h-11 items-center font-semibold hover:underline md:min-h-9"
		>
			{ booking.name }
		</Link>
		<StateBadge states={ getCampaignStates() } value={ booking.status } />
		<span className="text-muted">
			{ [
				booking.advertiser_name,
				`${ formatDate( booking.starts_at ) } – ${ booking.ends_at ? formatDate( booking.ends_at ) : __( 'no end', 'pressylo' ) }`,
			]
				.filter( Boolean )
				.join( ' · ' ) }
		</span>
	</li>
);

function PlaceCard( {
	slot,
	bookings,
	room,
}: {
	slot: AdSlot;
	bookings: Booking[];
	room: Room | undefined;
} ) {
	const facts = [
		slot.is_exclusive &&
			__( 'Only one sold campaign at a time.', 'pressylo' ),
		room?.usual_views &&
			sprintf(
				/* translators: %s: number of views. */
				__( 'Usually seen %s times a day.', 'pressylo' ),
				formatNumber( room.usual_views )
			),
	].filter( Boolean );
	return (
		<Card
			title={ slot.name }
			action={
				<>
					{ ! bookings.length && (
						<Badge tone="success">
							{ __( 'Free', 'pressylo' ) }
						</Badge>
					) }
					{ Boolean( room?.overbooked_days.length ) && (
						<Badge tone="danger">
							{ __( 'Too much sold', 'pressylo' ) }
						</Badge>
					) }
				</>
			}
		>
			{ facts.length > 0 && (
				<p className="text-muted">{ facts.join( ' ' ) }</p>
			) }
			<ul className="grid gap-1">
				{ bookings.map( ( booking ) => (
					<BookingLine
						key={ booking.campaign_id }
						booking={ booking }
					/>
				) ) }
			</ul>
		</Card>
	);
}

export default function AvailabilityScreen() {
	const { state, change } = useListState();
	const from = state.from ?? getToday();
	const until = state.until ?? shiftDay( from, DAYS_SHOWN );
	const { places, slots } = useAdSlots();
	const isRight = from <= until;
	const booked = useAction(
		getAdAvailability,
		{ from, until },
		{ keepsOld: true, isEnabled: isRight }
	);
	const used = slots.filter( ( { is_active: isActive } ) => isActive );
	const bookings = new Map(
		used.map( ( { key } ) => [
			key,
			( booked.data?.bookings ?? [] ).filter(
				( { slot_key: place } ) => place === key
			),
		] )
	);
	const rooms = new Map(
		( booked.data?.rooms ?? [] ).map( ( room ) => [ room.slot_key, room ] )
	);
	return (
		<>
			<PageHeader
				title={ __( 'Free places', 'pressylo' ) }
				description={ __(
					'Look here before you promise a place to an advertiser.',
					'pressylo'
				) }
			/>
			<div className="grid grid-cols-[minmax(0,1fr)] gap-4">
				<PeriodFields
					from={ from }
					until={ until }
					onChange={ ( days ) => change( days ) }
				/>
				{ ! isRight && (
					<Notice tone="warning">
						{ __(
							'The last day is before the first one.',
							'pressylo'
						) }
					</Notice>
				) }
				{ isRight && (
					<Loaded questions={ [ places, booked ] }>
						{ () => (
							<>
								<PlaceCalendar
									slots={ used }
									days={ listDays( from, until ) }
									bookings={ bookings }
									rooms={ rooms }
								/>
								{ used.map( ( slot ) => (
									<PlaceCard
										key={ slot.key }
										slot={ slot }
										bookings={
											bookings.get( slot.key ) ?? []
										}
										room={ rooms.get( slot.key ) }
									/>
								) ) }
							</>
						) }
					</Loaded>
				) }
			</div>
		</>
	);
}
