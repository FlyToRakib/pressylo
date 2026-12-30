/**
 * All ads, and the decision about new ones.
 */
import { ListPage, useListState } from '@pressylo/app';
import { can, useAction, useChange } from '@pressylo/data';
import {
	ActionRow,
	Button,
	Dialog,
	Facts,
	Notice,
	showError,
	showMessage,
	TextField,
} from '@pressylo/ui';
import { Link } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import { GalleryThumbnails } from 'lucide-react';
import { useState } from 'react';
import {
	approveCreative,
	type Creative,
	listCreatives,
	rejectCreative,
} from './ad-actions';
import { getCreativeTypes, getLabel, getReviewStates } from './ad-names';
import { StateBadge } from './ad-parts';
import { AdPreview } from './ad-preview';

function DecisionDialog( {
	ad,
	onClose,
}: {
	ad: Creative;
	onClose: () => void;
} ) {
	const [ isRefusing, setRefusing ] = useState( false );
	const [ reason, setReason ] = useState( '' );
	const finish = ( text: string ) => () => {
		showMessage( text );
		onClose();
	};
	const approve = useChange( approveCreative, {
		onFinished: finish( __( 'The ad was approved.', 'pressylo' ) ),
	} );
	const refuse = useChange( rejectCreative, {
		onFinished: finish( __( 'The ad was refused.', 'pressylo' ) ),
	} );
	const target = { creative_id: ad.id, version: ad.version };
	const mayDecide = can( 'approve_creatives' );
	return (
		<Dialog
			title={ `${ getLabel( getCreativeTypes(), ad.creative_type ) } ${ ad.size }` }
			isOpen
			isWide
			onClose={ onClose }
		>
			<AdPreview ad={ ad } />
			{ ad.phone_image_url && (
				<img
					src={ ad.phone_image_url }
					alt={ __( 'Picture for phones', 'pressylo' ) }
					className="max-h-60 max-w-full rounded-md border border-line object-contain"
				/>
			) }
			<Facts
				facts={ [
					[
						__( 'State', 'pressylo' ),
						<StateBadge
							key="state"
							states={ getReviewStates() }
							value={ ad.review_status }
						/>,
					],
					[ __( 'Advertiser', 'pressylo' ), ad.advertiser_name ],
					[
						__( 'Campaign', 'pressylo' ),
						<Link
							key="campaign"
							to={ `/ads/campaigns/${ ad.campaign_id }` }
							className="font-semibold text-accent-text hover:underline"
						>
							{ ad.campaign_name }
						</Link>,
					],
					[
						__( 'Leads to', 'pressylo' ),
						ad.target_url && (
							<a
								key="target"
								href={ ad.target_url }
								target="_blank"
								rel="noreferrer noopener"
								className="break-all text-accent-text hover:underline"
							>
								{ ad.target_url }
							</a>
						),
					],
					...( ad.paid_by
						? [
								[ __( 'Paid by', 'pressylo' ), ad.paid_by ] as [
									string,
									string,
								],
							]
						: [] ),
				] }
			/>
			{ ( ad.review_note || ad.link_problem ) && (
				<Notice tone="warning">
					{ ad.review_note && <p>{ ad.review_note }</p> }
					{ ad.link_problem && <p>{ ad.link_problem }</p> }
				</Notice>
			) }
			{ isRefusing && (
				<TextField
					label={ __( 'Why can it not be shown?', 'pressylo' ) }
					value={ reason }
					rows={ 3 }
					maxLength={ 500 }
					isRequired
					autoFocus
					onChange={ setReason }
				/>
			) }
			{ mayDecide && (
				<ActionRow>
					{ ad.review_status !== 'rejected' && (
						<Button
							kind={ isRefusing ? 'danger' : 'normal' }
							isPending={ refuse.isPending }
							isDisabled={ isRefusing && ! reason.trim() }
							onPress={ () =>
								isRefusing
									? refuse.mutate(
											{ ...target, reason },
											{ onError: showError }
										)
									: setRefusing( true )
							}
						>
							{ __( 'Refuse', 'pressylo' ) }
						</Button>
					) }
					{ ad.review_status !== 'approved' && ! isRefusing && (
						<Button
							kind="main"
							isPending={ approve.isPending }
							onPress={ () =>
								approve.mutate( target, { onError: showError } )
							}
						>
							{ __( 'Approve', 'pressylo' ) }
						</Button>
					) }
				</ActionRow>
			) }
		</Dialog>
	);
}

export default function CreativesScreen() {
	const { state, change } = useListState();
	const [ chosen, setChosen ] = useState< Creative | null >( null );
	// The inbox leads to one of them.
	const linked = useAction(
		listCreatives,
		{ filter: { id: Number( state.item ) } },
		{ isEnabled: Boolean( state.item ) }
	);
	const opened = chosen ?? ( state.item && linked.data?.items[ 0 ] ) ?? null;
	return (
		<ListPage
			screen="creatives"
			title={ __( 'Ads', 'pressylo' ) }
			description={ __(
				'Readers see an ad only after somebody has approved it.',
				'pressylo'
			) }
			action={ listCreatives }
			filters={ [
				{
					name: 'review_status',
					label: __( 'State', 'pressylo' ),
					choices: getReviewStates(),
				},
			] }
			hiddenFilters={ [ 'campaign_id' ] }
			columns={ [
				{
					key: 'ad',
					label: __( 'Ad', 'pressylo' ),
					isTitle: true,
					render: ( ad ) => (
						<Button
							kind="quiet"
							className="-ms-3.5 text-start text-ink"
							onPress={ () => setChosen( ad ) }
						>
							{ ad.headline ||
								`${ getLabel( getCreativeTypes(), ad.creative_type ) } ${ ad.size }` }
						</Button>
					),
				},
				{
					key: 'picture',
					label: __( 'Picture', 'pressylo' ),
					isExtra: true,
					render: ( { image_url: url } ) =>
						url ? (
							<img
								src={ url }
								alt=""
								loading="lazy"
								className="h-10 max-w-40 rounded-sm object-contain"
							/>
						) : (
							'–'
						),
				},
				{
					key: 'campaign_name',
					label: __( 'Campaign', 'pressylo' ),
					render: ( { campaign_name: name } ) => name,
				},
				{
					key: 'advertiser_name',
					label: __( 'Advertiser', 'pressylo' ),
					render: ( { advertiser_name: name } ) => name || '–',
				},
				{
					key: 'review_status',
					label: __( 'State', 'pressylo' ),
					render: ( { review_status: status } ) => (
						<StateBadge
							states={ getReviewStates() }
							value={ status }
						/>
					),
				},
			] }
			empty={ {
				icon: GalleryThumbnails,
				title: __( 'No ads yet', 'pressylo' ),
				text: __(
					'Ads are added to a campaign. All of them are listed here.',
					'pressylo'
				),
			} }
		>
			{ opened && (
				<DecisionDialog
					ad={ opened }
					onClose={ () => {
						setChosen( null );
						if ( state.item ) {
							change( { item: '' } );
						}
					} }
				/>
			) }
		</ListPage>
	);
}
