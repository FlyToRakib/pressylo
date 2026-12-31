/**
 * Places for ads: which are used, how large and what they cost.
 */
import { Form, type FormField, Loaded, SeveralChoices } from '@pressylo/app';
import { can, useAction } from '@pressylo/data';
import {
	Badge,
	Button,
	Card,
	Dialog,
	getButtonClasses,
	PageHeader,
	Row,
	showMessage,
} from '@pressylo/ui';
import { Link } from '@tanstack/react-router';
import { __, sprintf } from '@wordpress/i18n';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import {
	type AdSlot,
	createAdSlot,
	listAdSlots,
	updateAdSlot,
} from './ad-actions';
import { getDevices, getLabel, getPriceModels } from './ad-names';
import { formatMoney, MoneyField } from './ad-parts';

type Device = keyof AdSlot[ 'sizes' ];
const DEVICES: Device[] = [ 'desktop', 'tablet', 'phone' ];

/**
 * Whether a size fits into the largest one.
 *
 * @param size E.g. "300x250".
 * @param most E.g. "970x250". Empty when nothing fits.
 */
function isFitting( size: string, most: string ) {
	const [ width = 0, height = 0 ] = size.split( 'x' ).map( Number );
	const [ mostWidth = 0, mostHeight = 0 ] = most.split( 'x' ).map( Number );
	return width <= mostWidth && height <= mostHeight;
}

const OWN_LARGEST: Record< Device, string > = {
	desktop: '970x600',
	tablet: '728x600',
	phone: '336x600',
};

function SlotDialog( {
	slot,
	standardSizes,
	currency,
	onClose,
}: {
	slot: AdSlot | null;
	standardSizes: string[];
	currency: string;
	onClose: () => void;
} ) {
	const [ sizes, setSizes ] = useState(
		slot?.sizes ?? { desktop: [], tablet: [], phone: [] }
	);
	const fields: FormField[] = [
		{
			name: 'name',
			label: __( 'Name', 'pressylo' ),
			kind: 'text',
			maxLength: 120,
			isRequired: true,
		},
		{
			name: 'is_active',
			label: __( 'Use this place', 'pressylo' ),
			kind: 'switch',
		},
		{
			name: 'is_exclusive',
			label: __( 'Only one sold campaign at a time', 'pressylo' ),
			kind: 'switch',
		},
		{
			name: 'rate_model',
			label: __( 'How it is paid', 'pressylo' ),
			kind: 'choice',
			choices: getPriceModels(),
			isHalf: true,
		},
		{
			name: 'rate_amount',
			label: __( 'Usual price', 'pressylo' ),
			kind: 'custom',
			isHalf: true,
			render: ( { value, error, onChange } ) => (
				<MoneyField
					label={ __( 'Usual price', 'pressylo' ) }
					unit={ currency }
					amount={ Number( value ) }
					error={ error }
					onChange={ ( amount ) => onChange( String( amount ) ) }
				/>
			),
		},
	];
	const form = {
		fields,
		values: {
			name: slot?.name ?? '',
			is_active: slot?.is_active ?? true,
			is_exclusive: slot?.is_exclusive ?? false,
			rate_model: slot?.rate_model ?? 'fixed',
			rate_amount: String( slot?.rate_amount ?? 0 ),
		},
		prepare: ( values: Record< string, unknown > ) => ( {
			...values,
			rate_amount: Number( values.rate_amount ),
			sizes,
		} ),
		hasOtherParts: true,
		submitLabel: __( 'Save', 'pressylo' ),
		onCancel: onClose,
		onFinished: () => {
			showMessage( __( 'Saved.', 'pressylo' ) );
			onClose();
		},
		children: (
			<div className="grid gap-4 sm:grid-cols-3">
				{ DEVICES.map( ( device ) => {
					const most =
						slot?.largest[ device ] ?? OWN_LARGEST[ device ];
					const fitting = [
						...new Set( [ ...standardSizes, ...sizes[ device ] ] ),
					].filter( ( size ) => isFitting( size, most ) );
					return (
						fitting.length > 0 && (
							<SeveralChoices
								key={ device }
								label={ getLabel( getDevices(), device ) }
								choices={ fitting.map( ( size ) => ( {
									value: size,
									label: size.replace( 'x', ' × ' ),
								} ) ) }
								value={ sizes[ device ] }
								onChange={ ( chosen ) =>
									setSizes( { ...sizes, [ device ]: chosen } )
								}
							/>
						)
					);
				} ) }
			</div>
		),
	};
	return (
		<Dialog
			title={ slot?.name ?? __( 'New place', 'pressylo' ) }
			isOpen
			isWide
			onClose={ onClose }
		>
			{ slot ? (
				<Form
					{ ...form }
					action={ updateAdSlot }
					fixedInput={ {
						slot_key: slot.key,
						version: slot.version,
					} }
				/>
			) : (
				<>
					<p className="text-muted">
						{ __(
							'It can stand in a page or in a widget area, with the block “Ad”.',
							'pressylo'
						) }
					</p>
					<Form { ...form } action={ createAdSlot } />
				</>
			) }
		</Dialog>
	);
}

export default function SlotsScreen() {
	const [ opened, setOpened ] = useState< AdSlot | 'new' | null >( null );
	const places = useAction( listAdSlots, {} );
	const canChange = can( 'manage_ad_slots' );
	return (
		<>
			<PageHeader
				title={ __( 'Places for ads', 'pressylo' ) }
				description={ __(
					'Each place keeps its space free, so the page never jumps.',
					'pressylo'
				) }
				actions={
					<>
						{ can( 'manage_ad_networks' ) && (
							<Link
								to="/ads/networks"
								className={ getButtonClasses() }
							>
								{ __( 'Ad networks', 'pressylo' ) }
							</Link>
						) }
						{ canChange && (
							<>
								<Link
									to="/ads/prices"
									className={ getButtonClasses() }
								>
									{ __( 'Price list', 'pressylo' ) }
								</Link>
								<Link
									to="/ads/rules"
									className={ getButtonClasses() }
								>
									{ __( 'Rules', 'pressylo' ) }
								</Link>
								<Button
									kind="main"
									icon={ Plus }
									onPress={ () => setOpened( 'new' ) }
								>
									{ __( 'New place', 'pressylo' ) }
								</Button>
							</>
						) }
					</>
				}
			/>
			<Loaded questions={ [ places ] }>
				{ () => (
					<Card>
						{ places.data!.slots.map( ( slot ) => (
							<Row
								key={ slot.key }
								title={ slot.name }
								name={ slot.name }
								end={
									<>
										<Badge
											tone={
												slot.is_active
													? 'success'
													: 'neutral'
											}
										>
											{ slot.is_active
												? __( 'Used', 'pressylo' )
												: __( 'Not used', 'pressylo' ) }
										</Badge>
										{ canChange && (
											<Button
												onPress={ () =>
													setOpened( slot )
												}
											>
												{ __( 'Change', 'pressylo' ) }
											</Button>
										) }
									</>
								}
							>
								{ DEVICES.filter(
									( device ) => slot.sizes[ device ].length
								).map( ( device ) => (
									<span key={ device } className="block">
										{ sprintf(
											/* translators: 1: kind of device, 2: list of sizes. */
											__( '%1$s: %2$s', 'pressylo' ),
											getLabel( getDevices(), device ),
											slot.sizes[ device ].join( ', ' )
										) }
									</span>
								) ) }
								{ slot.rate_amount > 0 && (
									<span className="block">
										{ `${ formatMoney( slot.rate_amount, places.data!.currency ) } · ${ getLabel( getPriceModels(), slot.rate_model ) }` }
									</span>
								) }
							</Row>
						) ) }
					</Card>
				) }
			</Loaded>
			{ opened && (
				<SlotDialog
					slot={ opened === 'new' ? null : opened }
					standardSizes={ places.data!.standard_sizes }
					currency={ places.data!.currency }
					onClose={ () => setOpened( null ) }
				/>
			) }
		</>
	);
}
