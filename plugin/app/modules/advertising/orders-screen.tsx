/**
 * What was sold to advertisers.
 */
import { type Found, ListPage, useListState } from '@pressylo/app';
import { ActionError, can, formatDate, useChange } from '@pressylo/data';
import { ActionRow, Button, Dialog, Notice } from '@pressylo/ui';
import { Link, useNavigate } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import { ClipboardList, Plus } from 'lucide-react';
import { useState } from 'react';
import { createAdOrder, listAdOrders } from './ad-actions';
import { getOrderStates } from './ad-names';
import { AdvertiserChoice, formatMoney, StateBadge } from './ad-parts';

function NewOrder( { onClose }: { onClose: () => void } ) {
	const [ chosen, setChosen ] = useState< Found[] >( [] );
	const navigate = useNavigate();
	const create = useChange( createAdOrder, {
		onFinished: ( { id } ) =>
			void navigate( { to: `/ads/orders/${ id }` } ),
	} );
	const [ advertiser ] = chosen;
	const errors =
		create.error instanceof ActionError ? create.error.fields : {};
	return (
		<Dialog
			title={ __( 'New order', 'pressylo' ) }
			isOpen
			onClose={ onClose }
		>
			{ create.error && ! errors.advertiser_id && (
				<Notice tone="danger">{ create.error.message }</Notice>
			) }
			<AdvertiserChoice
				label={ __( 'Advertiser', 'pressylo' ) }
				isRequired
				chosen={ chosen }
				error={ errors.advertiser_id }
				onChange={ setChosen }
			/>
			<ActionRow>
				<Button onPress={ onClose }>
					{ __( 'Cancel', 'pressylo' ) }
				</Button>
				<Button
					kind="main"
					isDisabled={ ! advertiser }
					isPending={ create.isPending }
					onPress={ () =>
						create.mutate( { advertiser_id: advertiser!.id } )
					}
				>
					{ __( 'Create', 'pressylo' ) }
				</Button>
			</ActionRow>
		</Dialog>
	);
}

export default function OrdersScreen() {
	const { state, change } = useListState();
	const add = can( 'manage_own_orders' ) && (
		<Button
			kind="main"
			icon={ Plus }
			onPress={ () => change( { new: '1' } ) }
		>
			{ __( 'New order', 'pressylo' ) }
		</Button>
	);
	return (
		<ListPage
			screen="ad-orders"
			title={ __( 'Orders', 'pressylo' ) }
			description={ __(
				'An order says what an advertiser buys and what it costs. Invoices are made from it.',
				'pressylo'
			) }
			action={ listAdOrders }
			actions={ add }
			searchLabel={ __( 'Search by number', 'pressylo' ) }
			filters={ [
				{
					name: 'status',
					label: __( 'State', 'pressylo' ),
					choices: getOrderStates(),
				},
			] }
			hiddenFilters={ [ 'advertiser_id' ] }
			columns={ [
				{
					key: 'order_number',
					label: __( 'Number', 'pressylo' ),
					isTitle: true,
					render: ( { id, order_number: number } ) => (
						<Link
							to={ `/ads/orders/${ id }` }
							className="inline-flex min-h-11 items-center font-semibold hover:underline"
						>
							{ number }
						</Link>
					),
				},
				{
					key: 'advertiser_name',
					label: __( 'Advertiser', 'pressylo' ),
					render: ( { advertiser_name: name } ) => name,
				},
				{
					key: 'status',
					label: __( 'State', 'pressylo' ),
					render: ( { status } ) => (
						<StateBadge
							states={ getOrderStates() }
							value={ status }
						/>
					),
				},
				{
					key: 'total_amount',
					label: __( 'Total', 'pressylo' ),
					isNumber: true,
					render: ( { total_amount: amount, currency } ) =>
						formatMoney( amount, currency ),
				},
				{
					key: 'created_at',
					label: __( 'Created', 'pressylo' ),
					render: ( { created_at: moment } ) => formatDate( moment ),
				},
			] }
			empty={ {
				icon: ClipboardList,
				title: __( 'No orders yet', 'pressylo' ),
				text: __(
					'Write down what an advertiser wants to buy.',
					'pressylo'
				),
				action: add,
			} }
		>
			{ state.new && (
				<NewOrder onClose={ () => change( { new: '' } ) } />
			) }
		</ListPage>
	);
}
