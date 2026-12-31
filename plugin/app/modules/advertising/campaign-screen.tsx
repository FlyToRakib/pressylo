/**
 * One campaign: when, where and how often its ads are shown.
 */
import {
	type Found,
	Loaded,
	MomentField,
	Question,
	SeveralChoices,
	useLeaveWarning,
	useOpened,
	RecordHistory,
} from '@pressylo/app';
import {
	ActionError,
	can,
	formatDateTime,
	formatNumber,
	getToday,
	useAction,
	useChange,
} from '@pressylo/data';
import {
	Badge,
	Button,
	Card,
	Facts,
	getButtonClasses,
	Notice,
	NumberField,
	PageHeader,
	Row,
	SelectField,
	showError,
	Switch,
	TextField,
	UnsavedChanges,
} from '@pressylo/ui';
import { Link, useParams } from '@tanstack/react-router';
import { __, sprintf } from '@wordpress/i18n';
import { ChartNoAxesColumn, Plus } from 'lucide-react';
import { useState } from 'react';
import {
	type AdSlot,
	type Campaign,
	type Creative,
	endCampaign,
	getAdAvailability,
	getCampaign,
	listCreatives,
	pauseCampaign,
	startCampaign,
	updateCampaign,
} from './ad-actions';
import {
	getCampaignStates,
	getCreativeTypes,
	getLabel,
	getPriceModels,
	getReviewStates,
	getTiers,
} from './ad-names';
import {
	AdvertiserChoice,
	formatMoney,
	MoneyField,
	Progress,
	shiftDay,
	StateBadge,
	useAdSlots,
} from './ad-parts';
import { AdPreview } from './ad-preview';
import { getOpenTiers, isSold } from './campaigns-screen';
import { CreativeDialog } from './creative-dialog';
import { CampaignTargeting } from './campaign-targeting';

const DAYS_CHECKED = 90;
const DAILY_VIEWS_MOST = 100_000_000;
const VIEWS_MOST = 1_000_000_000;

/** What can be changed here. */
const EDITABLE = [
	'name',
	'priority_tier',
	'advertiser_id',
	'price_model',
	'unit_amount',
	'starts_at',
	'ends_at',
	'impression_goal',
	'click_goal',
	'budget_amount',
	'daily_limit',
	'is_even',
	'weight',
	'frequency_cap',
	'targeting',
	'slot_keys',
] as const;

/** The ads of a campaign. */
function AdsCard( {
	campaign,
	slots,
}: {
	campaign: Campaign;
	slots: AdSlot[];
} ) {
	const [ opened, setOpened ] = useState< Creative | 'new' | null >( null );
	const ads = useAction( listCreatives, {
		filter: { campaign_id: campaign.id },
	} );
	const isOpen = campaign.status !== 'ended';
	const canChange = can( 'manage_own_orders' );
	return (
		<Card
			title={ __( 'Ads', 'pressylo' ) }
			action={
				isOpen && (
					<Button icon={ Plus } onPress={ () => setOpened( 'new' ) }>
						{ __( 'Add an ad', 'pressylo' ) }
					</Button>
				)
			}
		>
			<Loaded questions={ [ ads ] }>
				{ () =>
					ads.data!.items.length ? (
						<>
							{ ads.data!.items.map( ( ad ) => {
								const kind = getLabel(
									getCreativeTypes(),
									ad.creative_type
								);
								return (
									<Row
										key={ ad.id }
										title={ `${ kind } ${ ad.size }` }
										name={ `${ kind } ${ ad.size } ${ ad.headline }` }
										end={
											<>
												<StateBadge
													states={ getReviewStates() }
													value={ ad.review_status }
												/>
												{ canChange && isOpen && (
													<Button
														onPress={ () =>
															setOpened( ad )
														}
													>
														{ __(
															'Change',
															'pressylo'
														) }
													</Button>
												) }
											</>
										}
									>
										<div className="mt-1.5 grid gap-1.5">
											<AdPreview ad={ ad } />
											{ ad.target_url && (
												<span className="break-all">
													{ ad.target_url }
												</span>
											) }
											{ ( ad.review_note ||
												ad.link_problem ) && (
												<span className="font-medium text-danger">
													{ [
														ad.review_note,
														ad.link_problem,
													]
														.filter( Boolean )
														.join( ' ' ) }
												</span>
											) }
										</div>
									</Row>
								);
							} ) }
						</>
					) : (
						<p className="text-muted">
							{ __( 'No ad yet.', 'pressylo' ) }
						</p>
					)
				}
			</Loaded>
			{ opened && (
				<CreativeDialog
					campaignId={ campaign.id }
					slots={ slots.filter( ( { key } ) =>
						campaign.slot_keys?.includes( key )
					) }
					ad={ opened === 'new' ? null : opened }
					onClose={ () => setOpened( null ) }
				/>
			) }
		</Card>
	);
}

/** State of a campaign, and the buttons that change it. */
function CampaignSteps( {
	campaign,
	isChanged,
}: {
	campaign: Campaign;
	isChanged: boolean;
} ) {
	const [ isEnding, setEnding ] = useState( false );
	const start = useChange( startCampaign );
	const pause = useChange( pauseCampaign );
	const end = useChange( endCampaign );
	const target = { campaign_id: campaign.id, version: campaign.version };
	const { status } = campaign;
	return (
		<div className="flex flex-wrap items-center gap-2">
			{ campaign.is_waiting_for_start ? (
				<Badge tone="info">{ __( 'Starts later', 'pressylo' ) }</Badge>
			) : (
				<StateBadge states={ getCampaignStates() } value={ status } />
			) }
			{ campaign.stop_reason && (
				<span className="text-muted">{ campaign.stop_reason }</span>
			) }
			<span className="ms-auto flex flex-wrap gap-2">
				<Link
					to="/ads/reports"
					search={ { campaign: campaign.id } as never }
					className={ getButtonClasses() }
				>
					<ChartNoAxesColumn size={ 16 } aria-hidden />
					{ __( 'Report', 'pressylo' ) }
				</Link>
				{ can( 'manage_campaigns' ) && status !== 'ended' && (
					<>
						{ status !== 'draft' && (
							<Button onPress={ () => setEnding( true ) }>
								{ __( 'End', 'pressylo' ) }
							</Button>
						) }
						{ status === 'running' ? (
							<Button
								isPending={ pause.isPending }
								onPress={ () =>
									pause.mutate( target, {
										onError: showError,
									} )
								}
							>
								{ __( 'Pause', 'pressylo' ) }
							</Button>
						) : (
							<Button
								kind="main"
								isDisabled={ isChanged }
								isPending={ start.isPending }
								onPress={ () =>
									start.mutate( target, {
										onError: showError,
									} )
								}
							>
								{ status === 'paused'
									? __( 'Continue', 'pressylo' )
									: __( 'Start', 'pressylo' ) }
							</Button>
						) }
					</>
				) }
			</span>
			{ isEnding && (
				<Question
					title={ __( 'End the campaign?', 'pressylo' ) }
					confirmLabel={ __( 'End', 'pressylo' ) }
					isPending={ end.isPending }
					error={ end.error }
					onClose={ () => setEnding( false ) }
					onConfirm={ () => end.mutate( target ) }
				>
					{ __(
						'It cannot be started again. To stop it for a while, pause it.',
						'pressylo'
					) }
				</Question>
			) }
		</div>
	);
}

/** Says so when more is sold than there is room for. */
function RoomNotice( {
	campaign,
	slots,
}: {
	campaign: Campaign;
	slots: AdSlot[];
} ) {
	const today = getToday();
	const start = campaign.starts_at?.slice( 0, 10 ) ?? today;
	const from = start > today ? start : today;
	const most = shiftDay( from, DAYS_CHECKED );
	const end = campaign.ends_at?.slice( 0, 10 ) ?? most;
	const until = end < most ? end : most;
	const booked = useAction(
		getAdAvailability,
		{ from, until },
		{ isEnabled: from <= until }
	);
	const full = ( booked.data?.rooms ?? [] )
		.filter(
			( { slot_key: key, overbooked_days: days } ) =>
				days.length && campaign.slot_keys?.includes( key )
		)
		.map(
			( { slot_key: key } ) =>
				slots.find( ( slot ) => slot.key === key )?.name ?? key
		);
	return (
		full.length > 0 && (
			<Notice tone="warning">
				<p>
					{ sprintf(
						/* translators: %s: names of places. */
						__(
							'More is sold than there is room for: %s. Choose more places, other days or fewer views.',
							'pressylo'
						),
						full.join( ', ' )
					) }
				</p>
				<Link
					to="/ads/availability"
					search={ { from, until } as never }
					className="inline-flex min-h-11 items-center font-semibold underline md:min-h-6"
				>
					{ __( 'Look at the calendar', 'pressylo' ) }
				</Link>
			</Notice>
		)
	);
}

/** What was delivered, in one line of numbers. */
const Delivered = ( { campaign }: { campaign: Campaign } ) => (
	<Card title={ __( 'Delivered', 'pressylo' ) }>
		<Facts
			facts={ [
				[
					__( 'Views', 'pressylo' ),
					formatNumber( campaign.delivered_impressions ),
				],
				[
					__( 'Clicks', 'pressylo' ),
					formatNumber( campaign.delivered_clicks ),
				],
				[
					__( 'Of the goal', 'pressylo' ),
					<Progress key="percent" percent={ campaign.percent } />,
				],
			] }
		/>
	</Card>
);

function CampaignForm( {
	campaign,
	slots,
	currency,
}: {
	campaign: Campaign;
	slots: AdSlot[];
	currency: string;
} ) {
	const first = useOpened( campaign );
	const [ values, setValues ] = useState( first );
	const save = useChange( updateCampaign );
	const change = ( changes: Partial< Campaign > ) =>
		setValues( { ...values, ...changes } );
	const isChanged = JSON.stringify( values ) !== JSON.stringify( first );
	useLeaveWarning( isChanged && ! save.isSuccess );
	const errors = save.error instanceof ActionError ? save.error.fields : {};
	const tier = values.priority_tier ?? 'standard';
	const model = values.price_model ?? 'fixed';
	const advertiser: Found[] = values.advertiser_id
		? [ { id: values.advertiser_id, name: values.advertiser_name } ]
		: [];
	return (
		<div className="grid gap-4">
			<CampaignSteps campaign={ campaign } isChanged={ isChanged } />
			{ campaign.problems.length > 0 && (
				<Notice tone="warning">
					{ campaign.problems.map( ( problem ) => (
						<p key={ problem }>{ problem }</p>
					) ) }
				</Notice>
			) }
			{ save.error && (
				<Notice tone="danger">
					<p>{ save.error.message }</p>
					{ errors.slot_keys && <p>{ errors.slot_keys }</p> }
				</Notice>
			) }
			{ isSold( tier ) && (
				<RoomNotice campaign={ campaign } slots={ slots } />
			) }
			<Delivered campaign={ campaign } />
			<AdsCard campaign={ campaign } slots={ slots } />
			<Card title={ __( 'About', 'pressylo' ) }>
				<div className="grid gap-4 sm:grid-cols-2">
					<TextField
						label={ __( 'Name', 'pressylo' ) }
						value={ values.name ?? '' }
						maxLength={ 190 }
						error={ errors.name }
						isRequired
						onChange={ ( name ) => change( { name } ) }
					/>
					<SelectField
						label={ __( 'Kind', 'pressylo' ) }
						choices={ getOpenTiers() }
						value={ tier }
						error={ errors.priority_tier }
						onChange={ ( value ) =>
							change( {
								priority_tier: value as 'standard',
								...( ! isSold( value ) && {
									advertiser_id: 0,
									advertiser_name: '',
								} ),
							} )
						}
					/>
					{ isSold( tier ) && (
						<div className="sm:col-span-2">
							<AdvertiserChoice
								label={ __( 'Advertiser', 'pressylo' ) }
								isRequired
								chosen={ advertiser }
								error={ errors.advertiser_id }
								onChange={ ( [ found ] ) =>
									change( {
										advertiser_id: found?.id ?? 0,
										advertiser_name: found?.name ?? '',
									} )
								}
							/>
						</div>
					) }
					<MomentField
						label={ __( 'Starts', 'pressylo' ) }
						value={ values.starts_at ?? null }
						error={ errors.starts_at }
						onChange={ ( moment ) =>
							change( { starts_at: moment ?? '' } )
						}
					/>
					<MomentField
						label={ __( 'Ends', 'pressylo' ) }
						value={ values.ends_at || null }
						error={ errors.ends_at }
						onChange={ ( moment ) =>
							change( { ends_at: moment ?? '' } )
						}
					/>
				</div>
			</Card>
			<Card title={ __( 'Places', 'pressylo' ) }>
				<SeveralChoices
					label={ __( 'Where the ads can stand', 'pressylo' ) }
					choices={ slots
						.filter(
							( { is_active: isActive, key } ) =>
								isActive || values.slot_keys?.includes( key )
						)
						.map( ( { key, name, sizes } ) => ( {
							value: key,
							label: `${ name }: ${ [
								...new Set( Object.values( sizes ).flat() ),
							].join( ', ' ) }`,
						} ) ) }
					value={ values.slot_keys ?? [] }
					error={ errors.slot_keys }
					onChange={ ( keys ) => change( { slot_keys: keys } ) }
				/>
			</Card>
			{ isSold( tier ) && (
				<Card title={ __( 'Price', 'pressylo' ) }>
					<div className="grid gap-4 sm:grid-cols-2">
						<SelectField
							label={ __( 'How it is paid', 'pressylo' ) }
							choices={ getPriceModels() }
							value={ model }
							onChange={ ( value ) =>
								change( { price_model: value as 'fixed' } )
							}
						/>
						<MoneyField
							label={ __( 'Price', 'pressylo' ) }
							unit={ currency }
							amount={ values.unit_amount ?? 0 }
							error={ errors.unit_amount }
							onChange={ ( amount ) =>
								change( { unit_amount: amount } )
							}
						/>
						{ model !== 'fixed' && (
							<MoneyField
								label={ __(
									'Ends when this is used',
									'pressylo'
								) }
								help={ __( '0 for no limit.', 'pressylo' ) }
								unit={ currency }
								amount={ values.budget_amount ?? 0 }
								error={ errors.budget_amount }
								onChange={ ( amount ) =>
									change( { budget_amount: amount } )
								}
							/>
						) }
					</div>
				</Card>
			) }
			<Card title={ __( 'How much', 'pressylo' ) }>
				<div className="grid gap-4 sm:grid-cols-2">
					<NumberField
						label={ __( 'Views that were promised', 'pressylo' ) }
						help={ __( '0 for no limit.', 'pressylo' ) }
						value={ values.impression_goal ?? 0 }
						minValue={ 0 }
						maxValue={ VIEWS_MOST }
						error={ errors.impression_goal }
						onChange={ ( goal ) =>
							change( { impression_goal: goal } )
						}
					/>
					<NumberField
						label={ __( 'Clicks that were promised', 'pressylo' ) }
						help={ __( '0 for no limit.', 'pressylo' ) }
						value={ values.click_goal ?? 0 }
						minValue={ 0 }
						maxValue={ VIEWS_MOST }
						error={ errors.click_goal }
						onChange={ ( goal ) => change( { click_goal: goal } ) }
					/>
					<NumberField
						label={ __( 'Most views in a day', 'pressylo' ) }
						help={ __( '0 for no limit.', 'pressylo' ) }
						value={ values.daily_limit ?? 0 }
						minValue={ 0 }
						maxValue={ DAILY_VIEWS_MOST }
						error={ errors.daily_limit }
						onChange={ ( limit ) =>
							change( { daily_limit: limit } )
						}
					/>
					<NumberField
						label={ __(
							'How often one reader sees it in a day',
							'pressylo'
						) }
						help={ __( '0 for no limit.', 'pressylo' ) }
						value={ values.frequency_cap ?? 0 }
						minValue={ 0 }
						maxValue={ 50 }
						error={ errors.frequency_cap }
						onChange={ ( cap ) => change( { frequency_cap: cap } ) }
					/>
					<NumberField
						label={ __(
							'How often, compared with others',
							'pressylo'
						) }
						value={ values.weight ?? 10 }
						minValue={ 1 }
						maxValue={ 100 }
						error={ errors.weight }
						onChange={ ( weight ) => change( { weight } ) }
					/>
					<div className="self-end">
						<Switch
							isSelected={ values.is_even ?? true }
							onChange={ ( isEven ) =>
								change( { is_even: isEven } )
							}
						>
							{ __(
								'Spread the views over the whole time',
								'pressylo'
							) }
						</Switch>
					</div>
				</div>
			</Card>
			<CampaignTargeting
				value={ values.targeting }
				error={ errors.targeting }
				onChange={ ( targeting ) => change( { targeting } ) }
			/>
			<UnsavedChanges
				isVisible={ isChanged }
				isPending={ save.isPending }
				onReset={ () => setValues( first ) }
				onSave={ () =>
					save.mutate( {
						campaign_id: first.id,
						version: first.version,
						...Object.fromEntries(
							EDITABLE.filter(
								( name ) =>
									JSON.stringify( values[ name ] ) !==
									JSON.stringify( first[ name ] )
							).map( ( name ) => [ name, values[ name ] ] )
						),
					} )
				}
			/>
		</div>
	);
}

/** For somebody who may only look, e.g. the advertiser. */
const CampaignFacts = ( {
	campaign,
	slots,
	currency,
}: {
	campaign: Campaign;
	slots: AdSlot[];
	currency: string;
} ) => (
	<div className="grid gap-4">
		<CampaignSteps campaign={ campaign } isChanged={ false } />
		<Delivered campaign={ campaign } />
		<Card title={ __( 'About', 'pressylo' ) }>
			<Facts
				facts={ [
					[
						__( 'Kind', 'pressylo' ),
						getLabel( getTiers(), campaign.priority_tier ?? '' ),
					],
					[
						__( 'Starts', 'pressylo' ),
						formatDateTime( campaign.starts_at ?? null ),
					],
					[
						__( 'Ends', 'pressylo' ),
						campaign.ends_at && formatDateTime( campaign.ends_at ),
					],
					[
						__( 'Places', 'pressylo' ),
						slots
							.filter( ( { key } ) =>
								campaign.slot_keys?.includes( key )
							)
							.map( ( { name } ) => name )
							.join( ', ' ),
					],
					[
						getLabel(
							getPriceModels(),
							campaign.price_model ?? 'fixed'
						),
						formatMoney( campaign.unit_amount ?? 0, currency ),
					],
				] }
			/>
		</Card>
		<AdsCard campaign={ campaign } slots={ slots } />
	</div>
);

export default function CampaignScreen() {
	const id = Number( useParams( { strict: false } ).id );
	const campaign = useAction( getCampaign, { campaign_id: id } );
	const { places, slots, currency } = useAdSlots();
	return (
		<Loaded questions={ [ campaign, places ] }>
			{ () => {
				const props = { campaign: campaign.data!, slots, currency };
				return (
					<>
						<PageHeader
							title={ campaign.data!.name ?? '' }
							history={
								<RecordHistory
									type="ad_campaign"
									id={ campaign.data!.id! }
									permission="view_own_campaigns"
								/>
							}
							description={ campaign.data!.advertiser_name }
						/>
						{ can( 'manage_own_orders' ) &&
						campaign.data!.status !== 'ended' ? (
							<CampaignForm
								key={ campaign.data!.version }
								{ ...props }
							/>
						) : (
							<CampaignFacts { ...props } />
						) }
					</>
				);
			} }
		</Loaded>
	);
}
