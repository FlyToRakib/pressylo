/**
 * Which campaign holds which place, and what is still free.
 */
import { Loaded, useListState } from '@pressylo/app';
import { formatDate, getToday, useAction } from '@pressylo/data';
import { Badge, Card, PageHeader } from '@pressylo/ui';
import { Link } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import { getAdAvailability } from './ad-actions';
import { getCampaignStates } from './ad-names';
import { PeriodFields, shiftDay, StateBadge, useAdSlots } from './ad-parts';

const DAYS_SHOWN = 30;

const readDay = ( day: string ) =>
	Date.parse( `${ day.slice( 0, 10 ) }T00:00Z` );

export default function AvailabilityScreen() {
	const { state, change } = useListState();
	const from = state.from ?? getToday();
	const until = state.until ?? shiftDay( from, DAYS_SHOWN );
	const { places, slots } = useAdSlots();
	const booked = useAction(
		getAdAvailability,
		{ from, until },
		{ keepsOld: true, isEnabled: from <= until }
	);
	const [ first, last ] = [ readDay( from ), readDay( until ) + 86_400_000 ];
	/** Percent of the shown time at which a day begins. */
	const getPlace = ( day: number ) =>
		( ( Math.min( last, Math.max( first, day ) ) - first ) /
			( last - first ) ) *
		100;
	return (
		<>
			<PageHeader
				title={ __( 'Free places', 'pressylo' ) }
				description={ __(
					'Look here before you promise a place to an advertiser.',
					'pressylo'
				) }
			/>
			<div className="grid gap-4">
				<PeriodFields
					from={ from }
					until={ until }
					onChange={ ( days ) => change( days ) }
				/>
				<Loaded questions={ [ places, booked ] }>
					{ () => (
						<>
							{ slots
								.filter(
									( { is_active: isActive } ) => isActive
								)
								.map( ( slot ) => {
									const bookings =
										booked.data!.bookings.filter(
											( { slot_key: key } ) =>
												key === slot.key
										);
									return (
										<Card
											key={ slot.key }
											title={ slot.name }
											action={
												! bookings.length && (
													<Badge tone="success">
														{ __(
															'Free',
															'pressylo'
														) }
													</Badge>
												)
											}
										>
											{ slot.is_exclusive && (
												<p className="text-muted">
													{ __(
														'Only one sold campaign at a time.',
														'pressylo'
													) }
												</p>
											) }
											<ul className="grid gap-3">
												{ bookings.map( ( booking ) => {
													const start = getPlace(
														readDay(
															booking.starts_at
														)
													);
													const end = booking.ends_at
														? getPlace(
																readDay(
																	booking.ends_at
																) + 86_400_000
															)
														: 100;
													return (
														<li
															key={
																booking.campaign_id
															}
														>
															<div className="flex flex-wrap items-center gap-x-3">
																<Link
																	to={ `/ads/campaigns/${ booking.campaign_id }` }
																	className="inline-flex min-h-11 items-center font-semibold hover:underline md:min-h-9"
																>
																	{
																		booking.name
																	}
																</Link>
																<StateBadge
																	states={ getCampaignStates() }
																	value={
																		booking.status
																	}
																/>
																<span className="text-muted">
																	{ [
																		booking.advertiser_name,
																		`${ formatDate( booking.starts_at ) } – ${ booking.ends_at ? formatDate( booking.ends_at ) : __( 'no end', 'pressylo' ) }`,
																	]
																		.filter(
																			Boolean
																		)
																		.join(
																			' · '
																		) }
																</span>
															</div>
															<div
																aria-hidden
																className="h-2 rounded-full bg-sunken"
															>
																<div
																	className="h-2 rounded-full bg-accent"
																	style={ {
																		marginInlineStart: `${ start }%`,
																		width: `${ Math.max( 1, end - start ) }%`,
																	} }
																/>
															</div>
														</li>
													);
												} ) }
											</ul>
										</Card>
									);
								} ) }
						</>
					) }
				</Loaded>
			</div>
		</>
	);
}
