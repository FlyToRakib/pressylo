import { ColorField, Loaded, useLeaveWarning } from '@pressylo/app';
import {
	ActionError,
	type ActionOutput,
	defineAction,
	useAction,
	useChange,
} from '@pressylo/data';
import {
	Card,
	EmptyState,
	PageHeader,
	RadioField,
	SelectField,
	showError,
	showMessage,
	Switch,
	UnsavedChanges,
} from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { Palette } from 'lucide-react';
import { useDeferredValue, useState } from 'react';

export const getAppearance = defineAction( 'front_page.get_appearance', 'GET' );
export const updateAppearance = defineAction(
	'front_page.update_appearance',
	'POST'
);

type Appearance = ActionOutput< 'front_page.get_appearance' >;
type Field = Appearance[ 'fields' ][ number ];
export type Values = Record< string, string | boolean >;

const COLOR = /^#[0-9a-f]{6}$/i;

/** Also for the setup. */
export function AppearanceField( {
	field,
	value,
	error,
	onChange,
}: {
	field: Field;
	value: string | boolean;
	error: string | undefined;
	onChange: ( values: Values ) => void;
} ) {
	const { key, label, help, kind, choices } = field;
	if ( kind === 'switch' ) {
		return (
			<Switch
				isSelected={ value === true }
				onChange={ ( isOn ) => onChange( { [ key ]: isOn } ) }
			>
				{ label }
			</Switch>
		);
	}
	if ( kind === 'color' ) {
		return (
			<ColorField
				label={ label }
				help={ help }
				value={ String( value ) }
				error={ error }
				onChange={ ( color ) => onChange( { [ key ]: color } ) }
			/>
		);
	}
	const choose = ( chosen: string ) =>
		onChange( {
			...( choices.find( ( choice ) => choice.value === chosen )?.sets ??
				{} ),
			[ key ]: chosen,
		} );
	const props = {
		label,
		help,
		choices,
		value: String( value ),
		error,
		onChange: choose,
	};
	return choices.length > 4 ? (
		<SelectField { ...props } />
	) : (
		<RadioField { ...props } />
	);
}

/** The real website with settings that are not saved. */
export function Preview( { url, values }: { url: string; values: Values } ) {
	const [ isPhone, setPhone ] = useState( false );
	const isReady = Object.values( values ).every(
		( value ) =>
			typeof value !== 'string' ||
			! value.startsWith( '#' ) ||
			COLOR.test( value )
	);
	const address = `${ url }&pressylo_look=${ encodeURIComponent(
		JSON.stringify( values )
	) }`;
	const [ shown, setShown ] = useState( address );
	const source = useDeferredValue( shown );
	if ( isReady && shown !== address ) {
		setShown( address );
	}
	return (
		<Card
			isFlush
			title={ __( 'Preview', 'pressylo' ) }
			action={
				<Switch isSelected={ isPhone } onChange={ setPhone }>
					{ __( 'As on a phone', 'pressylo' ) }
				</Switch>
			}
			className="overflow-hidden"
		>
			<iframe
				title={ __( 'Preview of the front page', 'pressylo' ) }
				src={ source }
				className={ `mx-auto block h-[70dvh] border-t border-line bg-white ${
					isPhone ? 'w-97.5 max-w-full' : 'w-full'
				}` }
			/>
		</Card>
	);
}

function AppearanceForm( { appearance }: { appearance: Appearance } ) {
	const [ changes, setChanges ] = useState< Values >( {} );
	const update = useChange( updateAppearance, {
		refreshes: [ 'platform' ],
		onFinished: () => {
			setChanges( {} );
			showMessage(
				__( 'It was saved. The website shows it at once.', 'pressylo' )
			);
		},
	} );
	const isChanged = Object.keys( changes ).length > 0;
	useLeaveWarning( isChanged );
	const values: Values = { ...appearance.values, ...changes };
	const errors =
		update.error instanceof ActionError ? update.error.fields : {};
	return (
		<>
			<div className="grid items-start gap-4 lg:grid-cols-[20rem_minmax(0,1fr)]">
				<Card>
					<div className="grid gap-5">
						{ appearance.fields.map( ( field ) => (
							<AppearanceField
								key={ field.key }
								field={ field }
								value={ values[ field.key ] ?? '' }
								error={ errors[ field.key ] }
								onChange={ ( added ) =>
									setChanges( { ...changes, ...added } )
								}
							/>
						) ) }
					</div>
				</Card>
				<Preview url={ appearance.preview_url } values={ values } />
			</div>
			<UnsavedChanges
				isVisible={ isChanged }
				isPending={ update.isPending }
				onReset={ () => {
					setChanges( {} );
					update.reset();
				} }
				onSave={ () =>
					update.mutate( { values: changes }, { onError: showError } )
				}
			/>
		</>
	);
}

export default function AppearancePage() {
	const appearance = useAction( getAppearance, {} );
	return (
		<>
			<PageHeader
				title={ __( 'Appearance', 'pressylo' ) }
				description={ __(
					'Choose a ready style, then change what you like.',
					'pressylo'
				) }
			/>
			<Loaded questions={ [ appearance ] }>
				{ () =>
					appearance.data!.fields.length ? (
						<AppearanceForm appearance={ appearance.data! } />
					) : (
						<EmptyState
							icon={ Palette }
							title={ appearance.data!.theme_name }
						>
							{ __(
								'This theme has its settings in WordPress, under Appearance. Pressylo Daily shows them here.',
								'pressylo'
							) }
						</EmptyState>
					)
				}
			</Loaded>
		</>
	);
}
