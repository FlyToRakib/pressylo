import { Loaded, MediaField, type MediaItem } from '@pressylo/app';
import {
	type ActionOutput,
	can,
	defineAction,
	getStart,
	isModuleOn,
	runAction,
	useAction,
} from '@pressylo/data';
import { Button, reloadPage, SelectField, TextField } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { useState } from 'react';
import { getAddresses } from '../settings/addresses-page';
import { BrandPreview } from '../settings/brand-preview';
import {
	type PageAddress,
	PageAddressField,
	savePageAddresses,
} from '../settings/page-addresses';
import { findLogoColor } from './logo-color';
import { type Setup, updateSettings } from './setup-actions';
import { StepFrame, useStep } from './step-frame';

const getBrand = defineAction( 'platform.get_brand', 'GET' );
const updateBrand = defineAction( 'platform.update_brand', 'POST' );

type Brand = ActionOutput< 'platform.get_brand' >;
type PictureKey = 'logo' | 'logo_dark' | 'site_icon';

function getCountryChoices( countries: Setup[ 'countries' ] ) {
	const names = new Intl.DisplayNames(
		[ getStart().locale.replaceAll( '_', '-' ) ],
		{ type: 'region' }
	);
	return countries
		.map( ( { code } ) => ( {
			value: code,
			label: names.of( code ) ?? code,
		} ) )
		.sort( ( a, b ) => a.label.localeCompare( b.label ) );
}

/** The country in whose time zone this computer is. */
const guessCountry = ( countries: Setup[ 'countries' ] ) => {
	const here = Intl.DateTimeFormat().resolvedOptions().timeZone;
	return (
		countries.find( ( { time_zones: zones } ) => zones.includes( here ) )
			?.code ?? ''
	);
};

function Questions( { brand, pages }: { brand: Brand; pages: PageAddress[] } ) {
	const { setup } = useStep();
	const { countries, languages, language: oldLanguage } = setup;
	const [ name, setName ] = useState( brand.name );
	const [ language, setLanguage ] = useState( oldLanguage );
	const [ country, setCountry ] = useState(
		() =>
			setup.country ||
			( setup.has_articles ? '' : guessCountry( countries ) )
	);
	const zones =
		countries.find( ( { code } ) => code === country )?.time_zones ?? [];
	const [ zone, setZone ] = useState(
		() =>
			setup.time_zone || Intl.DateTimeFormat().resolvedOptions().timeZone
	);
	const [ pictures, setPictures ] = useState<
		Partial< Record< PictureKey, MediaItem | null > >
	>( {} );
	const taken = pages.filter( ( { conflict } ) => conflict );
	const [ bases, setBases ] = useState( () =>
		Object.fromEntries(
			taken.map( ( { key, suggestion } ) => [ key, suggestion ] )
		)
	);
	const [ color, setColor ] = useState( '' );
	const [ logoColor, setLogoColor ] = useState( '' );
	const languageNames = Object.fromEntries( getStart().languages );
	const chosenZone = zones.includes( zone ) ? zone : ( zones[ 0 ] ?? '' );

	const picture = ( key: PictureKey, label: string ) => {
		const chosen = pictures[ key ];
		return (
			<MediaField
				label={ label }
				isForDark={ key === 'logo_dark' }
				url={
					chosen === undefined
						? brand.pictures[ key ].url
						: ( chosen?.url ?? '' )
				}
				onChange={ ( item ) => {
					setPictures( { ...pictures, [ key ]: item } );
					if ( key === 'logo' ) {
						setLogoColor( '' );
						if ( item ) {
							void findLogoColor( item.url ).then(
								setLogoColor,
								() => undefined
							);
						}
					}
				} }
			/>
		);
	};

	const urlOf = ( key: PictureKey ) => {
		const chosen = pictures[ key ];
		return chosen === undefined
			? brand.pictures[ key ].url
			: ( chosen?.url ?? '' );
	};

	const save = async () => {
		await runAction( updateBrand, {
			name,
			...Object.fromEntries(
				Object.entries( pictures ).map( ( [ key, item ] ) => [
					`${ key }_id`,
					item?.id ?? 0,
				] )
			),
			...( color && { accent_color: color } ),
		} );
		const currency = countries.find(
			( { code } ) => code === country
		)?.currency;
		if (
			currency &&
			isModuleOn( 'advertising' ) &&
			can( 'manage_ad_slots' )
		) {
			await runAction( updateSettings, {
				section: 'advertising',
				values: { currency },
			} );
		}
		// The menu shows the new name at once.
		getStart().publication_name = name;
		const hasMoved = await savePageAddresses( taken, bases );
		if ( hasMoved || language !== oldLanguage ) {
			// All texts come in the new language, from the new address.
			window.setTimeout( reloadPage, 600 );
		}
		return {
			language,
			...( country && { country, time_zone: chosenZone } ),
		};
	};

	return (
		<StepFrame
			step="publication"
			title={ __( 'What is your newspaper called?', 'pressylo' ) }
			text={ __(
				'Only the name is needed. You can change everything later.',
				'pressylo'
			) }
			onSave={ save }
		>
			<TextField
				label={ __( 'Name of the newspaper', 'pressylo' ) }
				value={ name }
				onChange={ setName }
				maxLength={ 200 }
				isRequired
			/>
			<div className="grid gap-4 sm:grid-cols-2">
				<SelectField
					label={ __( 'Country', 'pressylo' ) }
					help={ __(
						'Sets the time zone, the form of a date and the currency for ads.',
						'pressylo'
					) }
					value={ country }
					onChange={ setCountry }
					choices={ [
						{
							value: '',
							label: __( 'As WordPress is set', 'pressylo' ),
						},
						...getCountryChoices( countries ),
					] }
				/>
				{ zones.length > 1 && (
					<SelectField
						label={ __( 'Time zone', 'pressylo' ) }
						value={ chosenZone }
						onChange={ setZone }
						choices={ zones.map( ( one ) => ( {
							value: one,
							label: one.replaceAll( '_', ' ' ),
						} ) ) }
					/>
				) }
				{ languages.length > 1 && (
					<SelectField
						label={ __( 'Language of the website', 'pressylo' ) }
						help={ __(
							'More languages can be added in WordPress, under Settings, General.',
							'pressylo'
						) }
						value={ language }
						onChange={ setLanguage }
						choices={ languages.map( ( one ) => ( {
							value: one,
							label: languageNames[ one ] ?? one,
						} ) ) }
					/>
				) }
			</div>
			{ taken.length > 0 && (
				<div className="grid gap-4 sm:grid-cols-2">
					{ taken.map( ( page ) => (
						<PageAddressField
							key={ page.key }
							page={ page }
							value={ bases[ page.key ] ?? '' }
							onChange={ ( base ) =>
								setBases( { ...bases, [ page.key ]: base } )
							}
						/>
					) ) }
				</div>
			) }
			<div className="grid gap-4 sm:grid-cols-3">
				{ picture( 'logo', __( 'Logo', 'pressylo' ) ) }
				{ picture(
					'logo_dark',
					__( 'Logo for dark pages', 'pressylo' )
				) }
				{ picture( 'site_icon', __( 'Icon', 'pressylo' ) ) }
			</div>
			{ logoColor && (
				<div className="flex flex-wrap items-center gap-3">
					<span
						aria-hidden
						className="size-8 rounded-md border border-line"
						style={ { background: logoColor } }
					/>
					<span>
						{ __( 'This color is in your logo.', 'pressylo' ) }
					</span>
					<Button
						isDisabled={ color === logoColor }
						onPress={ () => setColor( logoColor ) }
					>
						{ color === logoColor
							? __( 'It is your brand color', 'pressylo' )
							: __( 'Use it as brand color', 'pressylo' ) }
					</Button>
				</div>
			) }
			<details>
				<summary className="cursor-pointer font-semibold">
					{ __( 'Preview in light and dark', 'pressylo' ) }
				</summary>
				<div className="mt-3">
					<BrandPreview
						look={ {
							name,
							accent: color || brand.accent_color,
							accentText: color
								? `color-mix(in srgb, ${ color } 45%, white)`
								: brand.palette.dark[ 'accent-text' ],
							logo: urlOf( 'logo' ),
							logoDark: urlOf( 'logo_dark' ),
							mark: brand.pictures.mark.url,
							icon: urlOf( 'site_icon' ),
							iconDark: brand.pictures.site_icon_dark.url,
						} }
					/>
				</div>
			</details>
		</StepFrame>
	);
}

export function PublicationStep() {
	const brand = useAction( getBrand, {} );
	const addresses = useAction( getAddresses, {} );
	return (
		<Loaded questions={ [ brand, addresses ] }>
			{ () => (
				<Questions
					brand={ brand.data! }
					pages={ addresses.data!.pages }
				/>
			) }
		</Loaded>
	);
}
