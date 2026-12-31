/**
 * What campaigns delivered, and what the newspaper earned with them.
 */
import { Loaded, useListState, saveReport } from '@pressylo/app';
import {
	can,
	formatDate,
	formatDayPart,
	formatNumber,
	getToday,
	useAction,
} from '@pressylo/data';
import {
	Button,
	Card,
	DayChart,
	Facts,
	Notice,
	PageHeader,
	SelectField,
	Table,
} from '@pressylo/ui';
import { __, sprintf } from '@wordpress/i18n';
import { Download } from 'lucide-react';
import { getAdIncome, getAdReport, listCampaigns } from './ad-actions';
import { formatMoney, PeriodFields, Progress, shiftDay } from './ad-parts';

const DAYS_SHOWN = 30;
const PERCENT = 100;

interface Counts {
	key: string;
	label: string;
	loaded: number;
	viewable: number;
	clicks: number;
}

/**
 * A share in percent.
 *
 * @param part  How many.
 * @param whole Of how many.
 */
const getShare = ( part: number, whole: number ) =>
	whole
		? sprintf(
				/* translators: %s: number. */
				__( '%s%%', 'pressylo' ),
				formatNumber( Math.min( 1, part / whole ) * PERCENT, 1 )
			)
		: '–';

const getRate = ( {
	viewable,
	clicks,
}: Pick< Counts, 'viewable' | 'clicks' > ) =>
	viewable
		? sprintf(
				/* translators: %s: number. */
				__( '%s%%', 'pressylo' ),
				formatNumber( ( clicks / viewable ) * PERCENT, 2 )
			)
		: '–';

function CountTable( { title, rows }: { title: string; rows: Counts[] } ) {
	return (
		<Card title={ title } isFlush>
			<Table
				label={ title }
				items={ rows }
				getKey={ ( { key } ) => key }
				columns={ [
					{
						key: 'label',
						label: title,
						isTitle: true,
						render: ( { label } ) => label,
					},
					{
						key: 'loaded',
						label: __( 'Loaded', 'pressylo' ),
						isNumber: true,
						render: ( { loaded } ) => formatNumber( loaded ),
					},
					{
						key: 'viewable',
						label: __( 'Seen', 'pressylo' ),
						isNumber: true,
						render: ( { viewable } ) => formatNumber( viewable ),
					},
					{
						key: 'share',
						label: __( 'Seen of the loaded', 'pressylo' ),
						isNumber: true,
						render: ( { viewable, loaded } ) =>
							getShare( viewable, loaded ),
					},
					{
						key: 'clicks',
						label: __( 'Clicks', 'pressylo' ),
						isNumber: true,
						render: ( { clicks } ) => formatNumber( clicks ),
					},
					{
						key: 'rate',
						label: __( 'Clicks of 100 views', 'pressylo' ),
						isNumber: true,
						render: getRate,
					},
				] }
			/>
		</Card>
	);
}

function CampaignReport( {
	id,
	from,
	until,
}: {
	id: number;
	from: string;
	until: string;
} ) {
	const report = useAction(
		getAdReport,
		{ campaign_id: id, from, until },
		{ keepsOld: true }
	);
	return (
		<Loaded questions={ [ report ] }>
			{ () => {
				const {
					campaign,
					days,
					total,
					earned_amount: earned,
					currency,
					...parts
				} = report.data!;
				const found = new Map(
					days.map( ( day ) => [ day.key, day ] )
				);
				const all: Counts[] = [];
				for ( let day = from; day <= until; day = shiftDay( day, 1 ) ) {
					all.push( {
						key: day,
						loaded: 0,
						viewable: 0,
						clicks: 0,
						...found.get( day ),
						label: formatDate( day ),
					} );
				}
				return (
					<>
						<Card
							title={ campaign.name ?? '' }
							action={
								<Button
									icon={ Download }
									onPress={ () =>
										void saveReport(
											`${ campaign.name } ${ from } ${ until }`,
											[
												[
													__( 'Day', 'pressylo' ),
													__( 'Loaded', 'pressylo' ),
													__( 'Seen', 'pressylo' ),
													__( 'Clicks', 'pressylo' ),
												],
												...all.map( ( day ) => [
													day.key,
													day.loaded,
													day.viewable,
													day.clicks,
												] ),
											]
										)
									}
								>
									{ __( 'Save as a table', 'pressylo' ) }
								</Button>
							}
						>
							<div className="grid gap-4">
								<Facts
									facts={ [
										[
											__( 'Seen', 'pressylo' ),
											<strong key="seen">
												{ formatNumber(
													total.viewable
												) }
											</strong>,
										],
										[
											__( 'Clicks', 'pressylo' ),
											formatNumber( total.clicks ),
										],
										[
											__(
												'Clicks of 100 views',
												'pressylo'
											),
											getRate( total ),
										],
										[
											__(
												'Seen of the loaded',
												'pressylo'
											),
											getShare(
												total.viewable,
												total.loaded
											),
										],
										[
											__(
												'Price of these days',
												'pressylo'
											),
											earned > 0 &&
												formatMoney( earned, currency ),
										],
										[
											__( 'Of the goal', 'pressylo' ),
											campaign.percent !== null && (
												<Progress
													key="goal"
													percent={ campaign.percent }
												/>
											),
										],
									] }
								/>
								<h3 className="font-semibold">
									{ __( 'Seen each day', 'pressylo' ) }
								</h3>
								<DayChart
									days={ all.map( ( day ) => ( {
										label: formatDayPart( day.key, 'full' ),
										value: day.viewable,
										text: formatNumber( day.viewable ),
									} ) ) }
								/>
							</div>
						</Card>
						<CountTable
							title={ __( 'Ad', 'pressylo' ) }
							rows={ parts.creatives }
						/>
						<CountTable
							title={ __( 'Place', 'pressylo' ) }
							rows={ parts.slots }
						/>
						<CountTable
							title={ __( 'Device', 'pressylo' ) }
							rows={ parts.devices }
						/>
						<CountTable
							title={ __( 'Day', 'pressylo' ) }
							rows={ all.filter( ( { key } ) =>
								found.has( key )
							) }
						/>
					</>
				);
			} }
		</Loaded>
	);
}

function Income( { from, until }: { from: string; until: string } ) {
	const income = useAction(
		getAdIncome,
		{ from, until },
		{ keepsOld: true }
	);
	return (
		<Loaded questions={ [ income ] }>
			{ () => {
				const data = income.data!;
				const money = ( amount: number ) =>
					formatMoney( amount, data.currency );
				const parts = [
					[ __( 'Month', 'pressylo' ), data.months ],
					[ __( 'Advertiser', 'pressylo' ), data.advertisers ],
					[ __( 'Kind', 'pressylo' ), data.kinds ],
					[ __( 'Place', 'pressylo' ), data.places ],
					[ __( 'Seller', 'pressylo' ), data.sellers ],
				] as const;
				return (
					<>
						<Card
							title={ __( 'Income from ads', 'pressylo' ) }
							action={
								<Button
									icon={ Download }
									onPress={ () =>
										void saveReport(
											`income ${ from } ${ until }`,
											[
												[
													__( 'By', 'pressylo' ),
													__( 'Name', 'pressylo' ),
													sprintf(
														/* translators: %s: currency, e.g. USD. */
														__(
															'Amount in %s',
															'pressylo'
														),
														data.currency
													),
												],
												...parts.flatMap(
													( [ by, rows ] ) =>
														rows.map( ( row ) => [
															by,
															row.label,
															row.net_amount /
																PERCENT,
														] )
												),
											]
										)
									}
								>
									{ __( 'Save as a table', 'pressylo' ) }
								</Button>
							}
						>
							<Facts
								facts={ [
									[
										__( 'Billed without tax', 'pressylo' ),
										<strong key="net">
											{ money( data.net_amount ) }
										</strong>,
									],
									[
										__( 'Tax', 'pressylo' ),
										money( data.tax_amount ),
									],
									[
										__( 'Paid', 'pressylo' ),
										money( data.paid_amount ),
									],
									[
										__( 'Still open', 'pressylo' ),
										money( data.open_amount ),
									],
								] }
							/>
						</Card>
						{ parts
							.filter( ( [ , rows ] ) => rows.length )
							.map( ( [ title, rows ] ) => (
								<Card key={ title } title={ title } isFlush>
									<Table
										label={ title }
										items={ rows }
										getKey={ ( { key } ) => key }
										columns={ [
											{
												key: 'label',
												label: title,
												isTitle: true,
												render: ( { label } ) => label,
											},
											{
												key: 'net_amount',
												label: __(
													'Without tax',
													'pressylo'
												),
												isNumber: true,
												render: ( {
													net_amount: amount,
												} ) => money( amount ),
											},
										] }
									/>
								</Card>
							) ) }
					</>
				);
			} }
		</Loaded>
	);
}

export default function ReportsScreen() {
	const { state, change } = useListState();
	const today = getToday();
	const from = state.from ?? shiftDay( today, 1 - DAYS_SHOWN );
	const until = state.until ?? today;
	const campaigns = useAction( listCampaigns, {} );
	const chosen = Number( state.campaign ?? 0 );
	const names = campaigns.data?.items ?? [];
	const mayCount = can( 'view_ad_reports' );
	return (
		<>
			<PageHeader
				title={ __( 'Reports about ads', 'pressylo' ) }
				description={ __(
					'An ad is seen when half of it was on the screen for one second.',
					'pressylo'
				) }
			/>
			<div className="grid gap-4">
				<div className="flex flex-wrap items-end gap-3">
					<div className="min-w-0 flex-[1_1_16rem] sm:max-w-80">
						<SelectField
							label={ __( 'Campaign', 'pressylo' ) }
							choices={ [
								{
									value: '0',
									label: mayCount
										? __( 'All: income', 'pressylo' )
										: __( 'Please choose', 'pressylo' ),
								},
								...names.map( ( { id, name } ) => ( {
									value: String( id ),
									label: name ?? '',
								} ) ),
								...( chosen &&
								! names.some( ( { id } ) => id === chosen )
									? [
											{
												value: String( chosen ),
												label: __(
													'An older campaign',
													'pressylo'
												),
											},
										]
									: [] ),
							] }
							value={ String( chosen ) }
							onChange={ ( id ) =>
								change( { campaign: id === '0' ? '' : id } )
							}
						/>
					</div>
					<PeriodFields
						from={ from }
						until={ until }
						onChange={ ( days ) => change( days ) }
					/>
				</div>
				{ from > until && (
					<Notice tone="warning">
						{ __(
							'The last day is before the first one.',
							'pressylo'
						) }
					</Notice>
				) }
				{ from <= until && chosen > 0 && (
					<CampaignReport
						id={ chosen }
						from={ from }
						until={ until }
					/>
				) }
				{ from <= until && ! chosen && mayCount && (
					<Income from={ from } until={ until } />
				) }
			</div>
		</>
	);
}
