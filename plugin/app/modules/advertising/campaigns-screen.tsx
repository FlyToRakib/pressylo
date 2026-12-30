/**
 * All campaigns.
 */
import { type Found, ListPage, useListState } from '@pressylo/app';
import {
	ActionError,
	can,
	formatDate,
	formatNumber,
	useChange,
} from '@pressylo/data';
import {
	ActionRow,
	Badge,
	Button,
	Dialog,
	Notice,
	SelectField,
	TextField,
} from '@pressylo/ui';
import { Link, useNavigate } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import { Megaphone, Plus } from 'lucide-react';
import { useState } from 'react';
import { createCampaign, listCampaigns } from './ad-actions';
import { getCampaignStates, getTiers } from './ad-names';
import { AdvertiserChoice, Progress, StateBadge } from './ad-parts';

export const isSold = ( tier: string ) =>
	tier === 'standard' || tier === 'sponsorship';

/**
 * Kinds of campaigns that this person may make. Networks and own ads belong
 * to nobody, so only people who see everything can make them.
 */
export const getOpenTiers = () =>
	getTiers().filter(
		( { value } ) => isSold( value ) || can( 'manage_advertisers' )
	);

function NewCampaign( { onClose }: { onClose: () => void } ) {
	const [ name, setName ] = useState( '' );
	const [ tier, setTier ] = useState( 'standard' );
	const [ advertiser, setAdvertiser ] = useState< Found[] >( [] );
	const navigate = useNavigate();
	const create = useChange( createCampaign, {
		onFinished: ( { id } ) =>
			void navigate( { to: `/ads/campaigns/${ id }` } ),
	} );
	const errors =
		create.error instanceof ActionError ? create.error.fields : {};
	return (
		<Dialog
			title={ __( 'New campaign', 'pressylo' ) }
			isOpen
			onClose={ onClose }
		>
			<form
				className="grid gap-4"
				onSubmit={ ( event ) => {
					event.preventDefault();
					create.mutate( {
						name,
						priority_tier: tier as 'standard',
						advertiser_id: isSold( tier )
							? ( advertiser[ 0 ]?.id ?? 0 )
							: 0,
					} );
				} }
			>
				{ create.error && ! errors.name && ! errors.advertiser_id && (
					<Notice tone="danger">{ create.error.message }</Notice>
				) }
				<TextField
					label={ __( 'Name', 'pressylo' ) }
					value={ name }
					maxLength={ 190 }
					error={ errors.name }
					isRequired
					autoFocus
					onChange={ setName }
				/>
				<SelectField
					label={ __( 'Kind', 'pressylo' ) }
					choices={ getOpenTiers() }
					value={ tier }
					onChange={ setTier }
				/>
				{ isSold( tier ) && (
					<AdvertiserChoice
						label={ __( 'Advertiser', 'pressylo' ) }
						isRequired
						chosen={ advertiser }
						error={ errors.advertiser_id }
						onChange={ setAdvertiser }
					/>
				) }
				<ActionRow>
					<Button onPress={ onClose }>
						{ __( 'Cancel', 'pressylo' ) }
					</Button>
					<Button
						type="submit"
						kind="main"
						isPending={ create.isPending }
					>
						{ __( 'Create', 'pressylo' ) }
					</Button>
				</ActionRow>
			</form>
		</Dialog>
	);
}

export default function CampaignsScreen() {
	const { state, change } = useListState();
	const add = can( 'manage_own_orders' ) && (
		<Button
			kind="main"
			icon={ Plus }
			onPress={ () => change( { new: '1' } ) }
		>
			{ __( 'New campaign', 'pressylo' ) }
		</Button>
	);
	return (
		<ListPage
			screen="campaigns"
			title={ __( 'Campaigns', 'pressylo' ) }
			description={ __(
				'A campaign says where, when and how often some ads are shown.',
				'pressylo'
			) }
			action={ listCampaigns }
			actions={ add }
			searchLabel={ __( 'Search campaigns', 'pressylo' ) }
			filters={ [
				{
					name: 'status',
					label: __( 'State', 'pressylo' ),
					choices: getCampaignStates(),
				},
			] }
			hiddenFilters={ [ 'advertiser_id', 'order_id' ] }
			columns={ [
				{
					key: 'name',
					label: __( 'Name', 'pressylo' ),
					isTitle: true,
					render: ( { id, name, advertiser_name: advertiser } ) => (
						<Link
							to={ `/ads/campaigns/${ id }` }
							className="inline-flex min-h-11 flex-col justify-center hover:underline"
						>
							<span className="font-semibold break-words">
								{ name }
							</span>
							{ advertiser && (
								<small className="text-muted">
									{ advertiser }
								</small>
							) }
						</Link>
					),
				},
				{
					key: 'status',
					label: __( 'State', 'pressylo' ),
					render: ( {
						status,
						is_waiting_for_start: isWaiting,
						creative_counts: counts,
					} ) => (
						<span className="flex flex-wrap gap-1.5">
							{ isWaiting ? (
								<Badge tone="info">
									{ __( 'Starts later', 'pressylo' ) }
								</Badge>
							) : (
								<StateBadge
									states={ getCampaignStates() }
									value={ status }
								/>
							) }
							{ counts.waiting > 0 && (
								<Badge tone="warning">
									{ __(
										'Ad waits for approval',
										'pressylo'
									) }
								</Badge>
							) }
						</span>
					),
				},
				{
					key: 'ends_at',
					label: __( 'Ends', 'pressylo' ),
					render: ( { ends_at: end } ) =>
						end ? formatDate( end ) : '–',
				},
				{
					key: 'views',
					label: __( 'Views', 'pressylo' ),
					isNumber: true,
					render: ( { delivered_impressions: views } ) =>
						formatNumber( views ),
				},
				{
					key: 'clicks',
					label: __( 'Clicks', 'pressylo' ),
					isNumber: true,
					render: ( { delivered_clicks: clicks } ) =>
						formatNumber( clicks ),
				},
				{
					key: 'percent',
					label: __( 'Delivered', 'pressylo' ),
					render: ( { percent } ) => <Progress percent={ percent } />,
				},
			] }
			empty={ {
				icon: Megaphone,
				title: __( 'No campaigns yet', 'pressylo' ),
				text: __(
					'Create a campaign, choose its places and add an ad.',
					'pressylo'
				),
				action: add,
			} }
		>
			{ state.new && (
				<NewCampaign onClose={ () => change( { new: '' } ) } />
			) }
		</ListPage>
	);
}
