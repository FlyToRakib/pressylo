import { ColorField, Loaded, useLeaveWarning } from '@pressylo/app';
import {
	ActionError,
	type ActionInput,
	type ActionOutput,
	defineAction,
	uploadPicture,
	useAction,
	useChange,
} from '@pressylo/data';
import {
	Button,
	Card,
	FileButton,
	NumberField,
	PageHeader,
	SelectField,
	showError,
	showMessage,
	Switch,
	TextField,
	UnsavedChanges,
} from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { ImageUp } from 'lucide-react';
import { useState } from 'react';

const getBrand = defineAction( 'platform.get_brand', 'GET' );
const updateBrand = defineAction( 'platform.update_brand', 'POST' );

type Brand = ActionOutput< 'platform.get_brand' >;
type Changes = ActionInput< 'platform.update_brand' >;
type PictureName = keyof Brand[ 'pictures' ];

const getPictures = (): Array< {
	name: PictureName;
	label: string;
	help: string;
	isDark?: boolean;
} > => [
	{
		name: 'logo',
		label: __( 'Logo', 'pressylo' ),
		help: __( 'At the top of the website and in emails.', 'pressylo' ),
	},
	{
		name: 'logo_dark',
		label: __( 'Logo on dark', 'pressylo' ),
		help: __( 'Without it the normal logo is used.', 'pressylo' ),
		isDark: true,
	},
	{
		name: 'mark',
		label: __( 'Small sign', 'pressylo' ),
		help: __( 'Square, for narrow places.', 'pressylo' ),
	},
	{
		name: 'site_icon',
		label: __( 'Icon', 'pressylo' ),
		help: __(
			'Square, at least 512 pixels. In browser tabs and as app.',
			'pressylo'
		),
	},
	{
		name: 'site_icon_dark',
		label: __( 'Icon on dark', 'pressylo' ),
		help: __( 'For browsers with a dark look.', 'pressylo' ),
		isDark: true,
	},
	{
		name: 'share_image',
		label: __( 'Sharing picture', 'pressylo' ),
		help: __(
			'1200 × 630 pixels. When a page without a picture is shared.',
			'pressylo'
		),
	},
];

function PictureField( {
	label,
	help,
	url,
	error,
	isDark,
	onChange,
}: {
	label: string;
	help: string;
	url: string;
	error: string | undefined;
	isDark: boolean;
	onChange: ( picture: { id: number; url: string } ) => void;
} ) {
	const [ isPending, setPending ] = useState( false );
	const upload = async ( file: File ) => {
		setPending( true );
		try {
			onChange( await uploadPicture( file ) );
		} catch ( problem ) {
			showError( problem );
		}
		setPending( false );
	};
	return (
		<div
			role="group"
			aria-label={ label }
			className="grid content-start gap-2"
		>
			<span className="font-medium">{ label }</span>
			<div
				className={ `grid h-24 place-items-center rounded-md border border-line p-2 ${
					isDark ? 'bg-[#15171c]' : 'bg-white'
				}` }
			>
				{ url ? (
					<img src={ url } alt="" className="max-h-20 max-w-full" />
				) : (
					<ImageUp
						size={ 22 }
						aria-hidden
						className="text-[#7c8798]"
					/>
				) }
			</div>
			<div className="flex flex-wrap gap-2">
				<FileButton
					accept="image/png,image/jpeg,image/webp"
					isPending={ isPending }
					onChoose={ ( file ) => void upload( file ) }
				>
					{ __( 'Upload', 'pressylo' ) }
				</FileButton>
				{ url && (
					<Button
						kind="quiet"
						onPress={ () => onChange( { id: 0, url: '' } ) }
					>
						{ __( 'Remove', 'pressylo' ) }
					</Button>
				) }
			</div>
			<p className="text-[13px] text-muted">{ help }</p>
			{ error && (
				<p className="text-[13px] font-medium text-danger">{ error }</p>
			) }
		</div>
	);
}

/** The colors as readers see them, on light and on dark. */
function ColorPreview( { accent, text }: { accent: string; text: string } ) {
	return (
		<div aria-hidden className="grid gap-3 sm:grid-cols-2">
			{ [
				{ page: '#ffffff', ink: '#0f172a', link: accent },
				{ page: '#1e2128', ink: '#f1f5f9', link: text },
			].map( ( { page, ink, link } ) => (
				<div
					key={ page }
					style={ { background: page, color: ink } }
					className="grid justify-items-start gap-2 rounded-md border border-line p-4"
				>
					<span
						style={ { color: link } }
						className="text-xs font-bold"
					>
						{ __( 'Politics', 'pressylo' ) }
					</span>
					<span className="text-base font-semibold">
						{ __( 'A headline of your newspaper', 'pressylo' ) }
					</span>
					<span
						style={ { background: accent } }
						className="rounded-md px-3 py-1.5 font-semibold text-white"
					>
						{ __( 'Subscribe', 'pressylo' ) }
					</span>
				</div>
			) ) }
		</div>
	);
}

function BrandForm( { brand }: { brand: Brand } ) {
	const [ changes, setChanges ] = useState< Changes >( {} );
	/** Addresses of pictures that are chosen and not saved. */
	const [ urls, setUrls ] = useState<
		Partial< Record< PictureName, string > >
	>( {} );
	const reset = () => {
		setChanges( {} );
		setUrls( {} );
	};
	const update = useChange( updateBrand, {
		onFinished: () => {
			reset();
			showMessage(
				__(
					'The brand was saved. The website shows it at once.',
					'pressylo'
				)
			);
		},
	} );
	const isChanged = Object.keys( changes ).length > 0;
	useLeaveWarning( isChanged );
	const values = { ...brand, ...changes };
	const { watermark } = values;
	const errors =
		update.error instanceof ActionError ? update.error.fields : {};
	const change = ( added: Changes ) => setChanges( { ...changes, ...added } );
	const changeWatermark = ( added: Partial< Brand[ 'watermark' ] > ) =>
		change( { watermark: { ...watermark, ...added } } );
	return (
		<div className="grid gap-4">
			<Card title={ __( 'Name', 'pressylo' ) }>
				<div className="grid gap-4 sm:grid-cols-2">
					<TextField
						label={ __( 'Name of the publication', 'pressylo' ) }
						value={ values.name }
						error={ errors.name }
						onChange={ ( name ) => change( { name } ) }
						maxLength={ 100 }
						isRequired
					/>
					<TextField
						label={ __( 'A short sentence below it', 'pressylo' ) }
						value={ values.tagline }
						error={ errors.tagline }
						onChange={ ( tagline ) => change( { tagline } ) }
						maxLength={ 190 }
					/>
				</div>
			</Card>
			<Card title={ __( 'Pictures', 'pressylo' ) }>
				<div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
					{ getPictures().map( ( { name, ...picture } ) => (
						<PictureField
							key={ name }
							{ ...picture }
							isDark={ picture.isDark ?? false }
							url={ urls[ name ] ?? brand.pictures[ name ].url }
							error={ errors[ `${ name }_id` ] }
							onChange={ ( { id, url } ) => {
								setUrls( { ...urls, [ name ]: url } );
								change( { [ `${ name }_id` ]: id } );
							} }
						/>
					) ) }
				</div>
			</Card>
			<Card title={ __( 'Color', 'pressylo' ) }>
				<div className="grid gap-4">
					<div className="grid gap-4 sm:grid-cols-2">
						<ColorField
							label={ __( 'Brand color', 'pressylo' ) }
							help={ __(
								'For links, buttons and small signs. White words must be readable on it.',
								'pressylo'
							) }
							value={ values.accent_color }
							error={ errors.accent_color }
							onChange={ ( color ) =>
								change( { accent_color: color } )
							}
						/>
						<ColorField
							label={ __( 'On dark', 'pressylo' ) }
							help={ __(
								'We choose a lighter one that fits. You can choose another.',
								'pressylo'
							) }
							value={
								values.accent_color_dark ||
								brand.palette.dark[ 'accent-text' ]
							}
							error={ errors.accent_color_dark }
							onChange={ ( color ) =>
								change( { accent_color_dark: color } )
							}
						/>
					</div>
					<ColorPreview
						accent={ values.accent_color }
						text={
							values.accent_color_dark ||
							brand.palette.dark[ 'accent-text' ]
						}
					/>
				</div>
			</Card>
			<Card title={ __( 'Watermark on pictures', 'pressylo' ) }>
				<div className="grid gap-4 sm:grid-cols-2">
					<SelectField
						label={ __( 'Show', 'pressylo' ) }
						choices={ [
							{
								value: 'off',
								label: __( 'Nothing', 'pressylo' ),
							},
							{
								value: 'logo',
								label: __( 'The logo', 'pressylo' ),
							},
							{
								value: 'text',
								label: __( 'The name', 'pressylo' ),
							},
						] }
						value={ watermark.kind }
						onChange={ ( kind ) =>
							changeWatermark( {
								kind: kind as typeof watermark.kind,
							} )
						}
					/>
					{ watermark.kind !== 'off' && (
						<>
							<SelectField
								label={ __( 'Corner', 'pressylo' ) }
								choices={ [
									{
										value: 'bottom_right',
										label: __( 'Bottom right', 'pressylo' ),
									},
									{
										value: 'bottom_left',
										label: __( 'Bottom left', 'pressylo' ),
									},
									{
										value: 'top_right',
										label: __( 'Top right', 'pressylo' ),
									},
									{
										value: 'top_left',
										label: __( 'Top left', 'pressylo' ),
									},
								] }
								value={ watermark.corner }
								onChange={ ( corner ) =>
									changeWatermark( {
										corner: corner as typeof watermark.corner,
									} )
								}
							/>
							<SelectField
								label={ __( 'Size', 'pressylo' ) }
								choices={ [
									{
										value: 'small',
										label: __( 'Small', 'pressylo' ),
									},
									{
										value: 'medium',
										label: __( 'Medium', 'pressylo' ),
									},
									{
										value: 'large',
										label: __( 'Large', 'pressylo' ),
									},
								] }
								value={ watermark.size }
								onChange={ ( size ) =>
									changeWatermark( {
										size: size as typeof watermark.size,
									} )
								}
							/>
							<NumberField
								label={ __( 'Strength', 'pressylo' ) }
								unit="%"
								minValue={ 10 }
								maxValue={ 100 }
								value={ watermark.strength }
								error={ errors[ 'watermark.strength' ] }
								onChange={ ( strength ) =>
									changeWatermark( { strength } )
								}
							/>
							<div className="sm:col-span-2">
								<Switch
									isSelected={ watermark.is_on_own_photos }
									onChange={ ( isOn ) =>
										changeWatermark( {
											is_on_own_photos: isOn,
										} )
									}
								>
									{ __(
										'Also on our own photos, not only on photocards',
										'pressylo'
									) }
								</Switch>
							</div>
						</>
					) }
				</div>
			</Card>
			<UnsavedChanges
				isVisible={ isChanged }
				isPending={ update.isPending }
				onReset={ () => {
					reset();
					update.reset();
				} }
				onSave={ () =>
					update.mutate( changes, { onError: showError } )
				}
			/>
		</div>
	);
}

export default function BrandPage() {
	const brand = useAction( getBrand, {} );
	return (
		<>
			<PageHeader
				title={ __( 'Brand', 'pressylo' ) }
				description={ __(
					'Once here, everywhere: website, Newsroom, emails and photocards.',
					'pressylo'
				) }
			/>
			<Loaded questions={ [ brand ] }>
				{ () => <BrandForm brand={ brand.data! } /> }
			</Loaded>
		</>
	);
}
