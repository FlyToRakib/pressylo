/**
 * Companies that buy ads.
 */
import {
	ColleagueChoice,
	Form,
	type FormField,
	ListPage,
	useListState,
} from '@pressylo/app';
import { can } from '@pressylo/data';
import { Badge, Button, Dialog, showMessage } from '@pressylo/ui';
import { Link } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import { Handshake, Plus } from 'lucide-react';
import { useState } from 'react';
import {
	type Advertiser,
	createAdvertiser,
	listAdvertisers,
	updateAdvertiser,
} from './ad-actions';
import { getCategories, getLabel } from './ad-names';

function AdvertiserDialog( {
	advertiser,
	onClose,
}: {
	advertiser: Advertiser | null;
	onClose: () => void;
} ) {
	const [ person, setPerson ] = useState( {
		id: advertiser?.sales_user_id ?? 0,
		name: advertiser?.sales_name ?? '',
	} );
	const canGive = can( 'manage_advertisers' );
	const fields: FormField[] = [
		{
			name: 'name',
			label: __( 'Name', 'pressylo' ),
			kind: 'text',
			isRequired: true,
			isHalf: true,
		},
		{
			name: 'category',
			label: __( 'What it sells', 'pressylo' ),
			kind: 'choice',
			choices: getCategories(),
			isHalf: true,
		},
		{
			name: 'contact_name',
			label: __( 'Contact person', 'pressylo' ),
			kind: 'text',
			isHalf: true,
		},
		{
			name: 'phone',
			label: __( 'Phone', 'pressylo' ),
			kind: 'text',
			maxLength: 40,
			isHalf: true,
		},
		{
			name: 'email',
			label: __( 'Email', 'pressylo' ),
			kind: 'email',
			help: __( 'Invoices and reports go there.', 'pressylo' ),
		},
		{
			name: 'address',
			label: __( 'Address', 'pressylo' ),
			kind: 'long_text',
			maxLength: 500,
		},
		{
			name: 'tax_number',
			label: __( 'Tax number', 'pressylo' ),
			kind: 'text',
			maxLength: 60,
		},
		{
			name: 'gets_report',
			label: __( 'Gets a report by email every month', 'pressylo' ),
			kind: 'switch',
		},
		{
			name: 'is_active',
			label: __( 'Still buys ads', 'pressylo' ),
			kind: 'switch',
		},
	];
	const form = {
		fields,
		values: {
			name: advertiser?.name ?? '',
			category: advertiser?.category ?? 'general',
			contact_name: advertiser?.contact_name ?? '',
			phone: advertiser?.phone ?? '',
			email: advertiser?.email ?? '',
			address: advertiser?.address ?? '',
			tax_number: advertiser?.tax_number ?? '',
			gets_report: advertiser?.gets_report ?? false,
			is_active: advertiser?.is_active ?? true,
		},
		prepare: ( values: Record< string, unknown > ) => ( {
			...values,
			...( canGive && { sales_user_id: person.id } ),
		} ),
		submitLabel: __( 'Save', 'pressylo' ),
		onCancel: onClose,
		onFinished: () => {
			showMessage( __( 'Saved.', 'pressylo' ) );
			onClose();
		},
		// The person is not one of its fields.
		hasOtherParts: true,
		children: canGive && (
			<ColleagueChoice
				label={ __( 'Who looks after it', 'pressylo' ) }
				chosen={ person.id ? [ person ] : [] }
				onChange={ ( [ found ] ) =>
					setPerson( found ?? { id: 0, name: '' } )
				}
			/>
		),
	};
	return (
		<Dialog
			title={ advertiser?.name ?? __( 'New advertiser', 'pressylo' ) }
			isOpen
			isWide
			onClose={ onClose }
		>
			{ advertiser ? (
				<>
					<Form
						{ ...form }
						action={ updateAdvertiser }
						fixedInput={ {
							advertiser_id: advertiser.id,
							version: advertiser.version,
						} }
					/>
					<div className="flex flex-wrap gap-x-4 border-t border-line pt-2">
						{ (
							[
								[
									'/ads/campaigns',
									__( 'Campaigns', 'pressylo' ),
								],
								[ '/ads/orders', __( 'Orders', 'pressylo' ) ],
								[
									'/ads/invoices',
									__( 'Invoices', 'pressylo' ),
								],
							] as const
						 ).map( ( [ to, label ] ) => (
							<Link
								key={ to }
								to={ to }
								search={
									{ advertiser_id: advertiser.id } as never
								}
								className="inline-flex min-h-11 items-center font-semibold text-accent-text hover:underline"
							>
								{ label }
							</Link>
						) ) }
					</div>
				</>
			) : (
				<Form { ...form } action={ createAdvertiser } />
			) }
		</Dialog>
	);
}

export default function AdvertisersScreen() {
	const { state, change } = useListState();
	const [ opened, setOpened ] = useState< Advertiser | null >( null );
	const add = (
		<Button
			kind="main"
			icon={ Plus }
			onPress={ () => change( { new: '1' } ) }
		>
			{ __( 'New advertiser', 'pressylo' ) }
		</Button>
	);
	return (
		<ListPage
			screen="advertisers"
			title={ __( 'Advertisers', 'pressylo' ) }
			action={ listAdvertisers }
			actions={ add }
			searchLabel={ __( 'Search advertisers', 'pressylo' ) }
			filters={ [
				{
					name: 'is_active',
					label: __( 'Buys ads', 'pressylo' ),
					choices: [
						{ value: 'true', label: __( 'Yes', 'pressylo' ) },
						{ value: 'false', label: __( 'No', 'pressylo' ) },
					],
				},
			] }
			columns={ [
				{
					key: 'name',
					label: __( 'Name', 'pressylo' ),
					isTitle: true,
					sort: 'name',
					render: ( advertiser ) => (
						<Button
							kind="quiet"
							className="-ms-3.5 text-start text-ink"
							onPress={ () => setOpened( advertiser ) }
						>
							{ advertiser.name }
						</Button>
					),
				},
				{
					key: 'category',
					label: __( 'What it sells', 'pressylo' ),
					render: ( { category } ) =>
						getLabel( getCategories(), category ),
				},
				{
					key: 'contact_name',
					label: __( 'Contact person', 'pressylo' ),
					render: ( { contact_name: name } ) => name || '–',
				},
				{
					key: 'sales_name',
					label: __( 'Who looks after it', 'pressylo' ),
					render: ( { sales_name: name } ) => name || '–',
				},
				{
					key: 'is_active',
					label: __( 'State', 'pressylo' ),
					render: ( { is_active: isActive } ) => (
						<Badge tone={ isActive ? 'success' : 'neutral' }>
							{ isActive
								? __( 'Active', 'pressylo' )
								: __( 'Former', 'pressylo' ) }
						</Badge>
					),
				},
			] }
			empty={ {
				icon: Handshake,
				title: __( 'No advertisers yet', 'pressylo' ),
				text: __(
					'Add the first company that buys ads from you.',
					'pressylo'
				),
				action: add,
			} }
		>
			{ ( state.new || opened ) && (
				<AdvertiserDialog
					advertiser={ opened }
					onClose={ () => {
						setOpened( null );
						if ( state.new ) {
							change( { new: '' } );
						}
					} }
				/>
			) }
		</ListPage>
	);
}
