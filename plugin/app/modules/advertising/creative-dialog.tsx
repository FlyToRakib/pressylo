/**
 * Adds an ad to a campaign, or changes one.
 */
import { Form, type FormField, Loaded, MediaField } from '@pressylo/app';
import { can, useAction } from '@pressylo/data';
import { Dialog, SelectField, showMessage } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { useState } from 'react';
import {
	type AdSlot,
	type Creative,
	getAdNetworks,
	submitCreative,
	updateCreative,
} from './ad-actions';
import { getCreativeTypes } from './ad-names';

type Device = keyof AdSlot[ 'sizes' ];

/**
 * All sizes of some places on some devices.
 *
 * @param slots   The places.
 * @param devices The devices.
 */
const collectSizes = ( slots: AdSlot[], devices: Device[] ) =>
	[
		...new Set(
			slots.flatMap( ( { sizes } ) =>
				devices.flatMap( ( device ) => sizes[ device ] )
			)
		),
	].map( ( size ) => ( { value: size, label: size.replace( 'x', ' × ' ) } ) );

function CreativeForm( {
	campaignId,
	slots,
	ad,
	networks,
	onClose,
}: {
	campaignId: number;
	slots: AdSlot[];
	ad: Creative | null;
	networks: Array< { value: string; label: string } >;
	onClose: () => void;
} ) {
	const [ type, setType ] = useState< string >(
		ad?.creative_type ?? 'image'
	);
	const [ media, setMedia ] = useState( {
		id: ad?.media_id ?? 0,
		url: ad?.image_url ?? '',
		name: ad?.video_url ? __( 'Video', 'pressylo' ) : '',
	} );
	const [ phone, setPhone ] = useState( {
		id: ad?.phone_media_id ?? 0,
		url: ad?.phone_image_url ?? '',
	} );
	const is =
		( ...types: string[] ) =>
		( { creative_type: chosen }: Record< string, unknown > ) =>
			types.includes( String( chosen ) );
	const sizes = collectSizes( slots, [ 'desktop', 'tablet', 'phone' ] );
	const none = [ { value: '', label: __( 'Please choose', 'pressylo' ) } ];
	const fields: FormField[] = [
		{
			name: 'creative_type',
			label: __( 'Kind of ad', 'pressylo' ),
			kind: 'custom',
			render: ( { value, onChange } ) => (
				<TypeChoice
					value={ value }
					hasNetworks={ networks.length > 0 || type === 'network' }
					onChange={ ( chosen ) => {
						setType( chosen );
						onChange( chosen );
					} }
				/>
			),
		},
		{
			name: 'network_key',
			label: __( 'Ad network', 'pressylo' ),
			kind: 'choice',
			choices: [ ...none, ...networks ],
			isShown: is( 'network' ),
			isHalf: true,
		},
		{
			name: 'network_unit',
			label: __( 'Number of the ad there', 'pressylo' ),
			kind: 'text',
			maxLength: 120,
			isShown: is( 'network' ),
			isHalf: true,
		},
		{
			name: 'size',
			label: __( 'Size', 'pressylo' ),
			help: __(
				'The picture must have exactly this size, or twice of it.',
				'pressylo'
			),
			kind: 'choice',
			choices: [ ...none, ...sizes ],
			isShown: is( 'image' ),
		},
		{
			name: 'network_size',
			label: __( 'Size', 'pressylo' ),
			kind: 'choice',
			choices: [ ...none, ...sizes ],
			isShown: is( 'network' ),
		},
		{
			name: 'headline',
			label: __( 'Headline', 'pressylo' ),
			kind: 'text',
			maxLength: 90,
			isShown: is( 'text', 'native' ),
		},
		{
			name: 'body',
			label: __( 'Text', 'pressylo' ),
			kind: 'long_text',
			maxLength: 200,
			isShown: is( 'text', 'native' ),
		},
		{
			name: 'alt_text',
			label: __( 'What the picture says', 'pressylo' ),
			help: __(
				'For people who cannot see it. Write the words that stand in it.',
				'pressylo'
			),
			kind: 'text',
			maxLength: 300,
			isShown: is( 'image' ),
		},
		{
			name: 'target_url',
			label: __( 'Where a click leads', 'pressylo' ),
			kind: 'text',
			maxLength: 1000,
			isShown: is( 'image', 'text', 'native', 'video' ),
		},
		{
			name: 'paid_by',
			label: __( 'Paid by', 'pressylo' ),
			help: __(
				'Needed for politics. It stands below the ad.',
				'pressylo'
			),
			kind: 'text',
			isExtra: true,
			isShown: is( 'image', 'text', 'native', 'video' ),
		},
		{
			name: 'phone_size',
			label: __( 'Other size on phones', 'pressylo' ),
			kind: 'choice',
			choices: [
				{ value: '', label: __( 'None', 'pressylo' ) },
				...collectSizes( slots, [ 'phone' ] ),
			],
			isExtra: true,
			isShown: is( 'image' ),
		},
		{
			name: 'weight',
			label: __( 'How often, compared with the others', 'pressylo' ),
			kind: 'number',
			minValue: 1,
			maxValue: 100,
			isExtra: true,
		},
	];
	const hasPicture = [ 'image', 'native', 'video' ].includes( type );
	const form = {
		fields,
		values: {
			creative_type: type,
			network_key: ad?.network_key ?? networks[ 0 ]?.value ?? '',
			network_unit: ad?.network_unit ?? '',
			size: ad?.size ?? '',
			network_size: ad?.size ?? '',
			headline: ad?.headline ?? '',
			body: ad?.body ?? '',
			alt_text: ad?.alt_text ?? '',
			target_url: ad?.target_url ?? '',
			paid_by: ad?.paid_by ?? '',
			phone_size: ad?.phone_size ?? '',
			weight: ad?.weight ?? 10,
		},
		prepare: ( {
			network_size: networkSize,
			...values
		}: Record< string, unknown > ) => ( {
			...values,
			...( networkSize !== undefined && { size: networkSize } ),
			media_id: hasPicture ? media.id : 0,
			phone_media_id: type === 'image' ? phone.id : 0,
		} ),
		findField: ( path: string ) =>
			path === 'size' && type === 'network' ? 'network_size' : path,
		submitLabel: ad
			? __( 'Save', 'pressylo' )
			: __( 'Hand in', 'pressylo' ),
		onCancel: onClose,
		onFinished: () => {
			showMessage(
				__( 'The ad was saved. It waits for approval.', 'pressylo' )
			);
			onClose();
		},
		// The pictures are not among its fields.
		hasOtherParts: true,
		children: hasPicture && (
			<>
				<MediaField
					key={ type === 'video' ? 'video' : 'image' }
					label={
						type === 'video'
							? __( 'Video', 'pressylo' )
							: __( 'Picture', 'pressylo' )
					}
					type={ type === 'video' ? 'video' : 'image' }
					url={ type === 'video' ? '' : media.url }
					name={ media.name }
					onChange={ ( item ) =>
						setMedia( {
							id: item?.id ?? 0,
							url: item?.preview_url ?? '',
							name: item?.title ?? '',
						} )
					}
				/>
				{ type === 'image' && (
					<MediaField
						label={ __( 'Other picture for phones', 'pressylo' ) }
						url={ phone.url }
						onChange={ ( item ) =>
							setPhone( {
								id: item?.id ?? 0,
								url: item?.preview_url ?? '',
							} )
						}
					/>
				) }
			</>
		),
	};
	return ad ? (
		<Form
			{ ...form }
			action={ updateCreative }
			fixedInput={ { creative_id: ad.id, version: ad.version } }
		/>
	) : (
		<Form
			{ ...form }
			action={ submitCreative }
			fixedInput={ { campaign_id: campaignId } }
		/>
	);
}

const TypeChoice = ( {
	value,
	hasNetworks,
	onChange,
}: {
	value: string;
	hasNetworks: boolean;
	onChange: ( value: string ) => void;
} ) => (
	<SelectField
		label={ __( 'Kind of ad', 'pressylo' ) }
		choices={ getCreativeTypes().filter(
			( choice ) => choice.value !== 'network' || hasNetworks
		) }
		value={ value }
		onChange={ onChange }
	/>
);

export function CreativeDialog( {
	campaignId,
	slots,
	ad,
	onClose,
}: {
	campaignId: number;
	/** Places of the campaign. */
	slots: AdSlot[];
	/** Null for a new one. */
	ad: Creative | null;
	onClose: () => void;
} ) {
	const mayUseNetworks = can( 'manage_campaigns' );
	const facts = useAction( getAdNetworks, {}, { isEnabled: mayUseNetworks } );
	const form = (
		<CreativeForm
			campaignId={ campaignId }
			slots={ slots }
			ad={ ad }
			networks={ ( facts.data?.networks ?? [] )
				.filter( ( { account } ) => account )
				.map( ( { key, label } ) => ( { value: key, label } ) ) }
			onClose={ onClose }
		/>
	);
	return (
		<Dialog
			title={
				ad
					? __( 'Change the ad', 'pressylo' )
					: __( 'New ad', 'pressylo' )
			}
			isOpen
			isWide
			onClose={ onClose }
		>
			{ mayUseNetworks ? (
				<Loaded questions={ [ facts ] }>{ () => form }</Loaded>
			) : (
				form
			) }
		</Dialog>
	);
}
