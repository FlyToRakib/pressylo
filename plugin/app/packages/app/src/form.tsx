/**
 * The one form of the app. A screen says which fields it needs; how they look,
 * what is wrong and how it is sent is the same everywhere.
 */
import {
	ActionError,
	type ActionInput,
	type ActionName,
	type ActionOutput,
	type ActionReference,
	useChange,
} from '@pressylo/data';
import {
	ActionRow,
	Button,
	type Choice,
	joinClasses,
	loadLater,
	Notice,
	NumberField,
	RadioField,
	SelectField,
	Switch,
	TextField,
} from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { Fragment, type ReactNode, useEffect, useState } from 'react';
import { Controller, useForm, type UseFormReturn } from 'react-hook-form';
import { DateField } from './lazy-date-field';
import {
	type Differences,
	joinVersions,
	type Value,
	type Values,
} from './newer-version';

export interface FormField {
	name: string;
	label: string;
	kind:
		| 'text'
		| 'email'
		| 'long_text'
		| 'number'
		| 'choice'
		| 'radio'
		| 'date'
		| 'switch'
		| 'custom';
	help?: string;
	isRequired?: boolean;
	choices?: Choice[];
	unit?: string;
	minValue?: number;
	maxValue?: number;
	maxLength?: number;
	/** Hidden behind "More fields" until somebody needs it. */
	isExtra?: boolean;
	/** Stands above the field and begins a new part of a long form. */
	heading?: string;
	/** Two of these stand beside each other when there is space. */
	isHalf?: boolean;
	isShown?: ( values: Values ) => boolean;
	/** Draws a field of the kind "custom", e.g. one that depends on another. */
	render?: ( props: CustomFieldProps ) => ReactNode;
}

export interface CustomFieldProps {
	value: string;
	/** All fields of the form. */
	values: Values;
	error: string | undefined;
	onChange: ( value: string ) => void;
	/** Fills in another field of the form. */
	onOther: ( name: string, value: string ) => void;
}

const DifferenceList = loadLater(
	async () =>
		(
			await import(
				/* webpackChunkName: "differences" */ './difference-list'
			)
		).DifferenceList
);

interface FormProps< Name extends ActionName > {
	action: ActionReference< Name >;
	fields: FormField[];
	values?: Values;
	/** Sent with the fields, e.g. the id. */
	fixedInput?: Record< string, unknown >;
	/** Changes what is sent. */
	prepare?: ( values: Values ) => Record< string, unknown >;
	refreshes?: string[];
	submitLabel: string;
	onFinished: ( output: ActionOutput< Name > ) => void;
	/** Name of the field in this form for a path like "watermark.kind". */
	findField?: ( path: string ) => string;
	/** The server said no. True when the screen deals with it itself. */
	onRefused?: ( error: ActionError, input: ActionInput< Name > ) => boolean;
	onCancel?: () => void;
	/** The screen keeps parts of the record itself, so versions cannot be joined. */
	hasOtherParts?: boolean;
	children?: ReactNode;
}

/** More fields than fit on a screen: then a summary stands on top. */
const LONG_FORM = 6;

const EMPTY = { number: 0, switch: false } as const;

function getFirstValues( fields: FormField[], values: Values = {} ): Values {
	return Object.fromEntries(
		fields.map( ( { name, kind } ) => [
			name,
			values[ name ] ??
				( kind === 'number' || kind === 'switch' ? EMPTY[ kind ] : '' ),
		] )
	);
}

/** A saved value in the kind of the field, e.g. "" for nothing. */
function convertLike( example: Value | undefined, value: unknown ): Value {
	if ( typeof example === 'number' ) {
		return Number( value );
	}
	return typeof example === 'boolean'
		? Boolean( value )
		: String( value ?? '' );
}

/** A value of a field as people read it. */
function writeValue( field: FormField, value: Value | undefined ) {
	if ( typeof value === 'boolean' ) {
		return value ? __( 'Yes', 'pressylo' ) : __( 'No', 'pressylo' );
	}
	return (
		field.choices?.find( ( choice ) => choice.value === String( value ) )
			?.label ?? String( value ?? '' )
	);
}

/**
 * Follows the version of the record. When somebody else saves it, the changes
 * of both are joined.
 *
 * @param form          Form.
 * @param first         Values that the screen gives.
 * @param version       Version that the screen gives, 0 for something new.
 * @param hasOtherParts Whether they cannot be joined.
 */
function useVersion(
	form: UseFormReturn< Values >,
	first: Values,
	version: number,
	hasOtherParts: boolean
) {
	const [ seen, setSeen ] = useState( { version, values: first } );
	const [ isSaved, setSaved ] = useState( false );
	const [ differences, setDifferences ] = useState< Differences >( {} );

	const join = ( others: Values, newVersion: number ) => {
		const found = joinVersions( seen.values, form.getValues(), others );
		Object.entries( found.taken ).forEach( ( [ name, value ] ) =>
			form.setValue( name, value )
		);
		setDifferences( { ...differences, ...found.differences } );
		setSeen( {
			version: newVersion,
			values: { ...seen.values, ...others },
		} );
	};

	useEffect( () => {
		if ( version <= seen.version ) {
			return;
		}
		if ( isSaved ) {
			setSeen( { version, values: first } );
			setSaved( false );
		} else if ( ! hasOtherParts ) {
			join( first, version );
		}
		// eslint-disable-next-line react-hooks/exhaustive-deps -- Only a new version matters.
	}, [ version ] );

	return {
		version: seen.version,
		differences,
		join,
		finish: () => setSaved( true ),
		decide: ( name: string, isOwn: boolean ) => {
			const { [ name ]: other, ...rest } = differences;
			if ( ! isOwn ) {
				form.setValue( name, other! );
			}
			setDifferences( rest );
		},
	};
}

interface InputProps {
	field: FormField;
	value: string | number | boolean;
	values: Values;
	error: string | undefined;
	onChange: ( value: string | number | boolean ) => void;
	onOther: ( name: string, value: string ) => void;
	onBlur: () => void;
}

/** Like the text below a text field. */
const WrongInput = ( { text }: { text: string | undefined } ) =>
	text && (
		<p className="mt-1 text-[13px] font-medium text-danger">{ text }</p>
	);

/**
 * Draws a field of a screen. When the screen does not look at what is wrong,
 * it stands below the field: a refusal is never without its reason.
 *
 * @param field Field.
 * @param parts What the screen gets.
 */
function renderCustom( field: FormField, parts: CustomFieldProps ) {
	let isShown = false;
	const drawn = field.render?.( {
		value: parts.value,
		values: parts.values,
		onChange: parts.onChange,
		onOther: parts.onOther,
		get error() {
			isShown = true;
			return parts.error;
		},
	} );
	return (
		<>
			{ drawn }
			{ ! isShown && <WrongInput text={ parts.error } /> }
		</>
	);
}

function FormInput( {
	field,
	value,
	values,
	error,
	onChange,
	onOther,
	onBlur,
}: InputProps ) {
	const shared = {
		label: field.label,
		help: field.help,
		error,
		isRequired: field.isRequired ?? false,
	};
	switch ( field.kind ) {
		case 'number':
			return (
				<NumberField
					{ ...shared }
					value={ Number( value ) }
					onChange={ onChange }
					{ ...( field.minValue !== undefined && {
						minValue: field.minValue,
					} ) }
					{ ...( field.maxValue !== undefined && {
						maxValue: field.maxValue,
					} ) }
					{ ...( field.unit && { unit: field.unit } ) }
				/>
			);
		case 'choice':
		case 'radio': {
			const Field = field.kind === 'choice' ? SelectField : RadioField;
			return (
				<Field
					{ ...shared }
					choices={ field.choices ?? [] }
					value={ String( value ) }
					onChange={ onChange }
				/>
			);
		}
		case 'switch':
			return (
				<>
					<Switch
						isSelected={ Boolean( value ) }
						onChange={ onChange }
					>
						{ field.label }
						{ field.help && (
							<small className="block text-muted">
								{ field.help }
							</small>
						) }
					</Switch>
					<WrongInput text={ error } />
				</>
			);
		case 'custom':
			return renderCustom( field, {
				value: String( value ),
				values,
				error,
				onChange,
				onOther,
			} );
		case 'date':
			return (
				<DateField
					{ ...shared }
					value={ String( value ) }
					onChange={ onChange }
				/>
			);
		default:
			return (
				<TextField
					{ ...shared }
					value={ String( value ) }
					onChange={ onChange }
					onBlur={ onBlur }
					type={ field.kind === 'email' ? 'email' : 'text' }
					maxLength={ field.maxLength ?? 190 }
					{ ...( field.kind === 'long_text' && {
						rows: 3,
					} ) }
				/>
			);
	}
}

/**
 * A field that is not shown has no value. A number made from it is none, and
 * would reach the server as null.
 *
 * @param values What is sent.
 */
const dropMissingNumbers = ( values: Record< string, unknown > ) =>
	Object.fromEntries(
		Object.entries( values ).filter(
			( [ , value ] ) => ! Number.isNaN( value )
		)
	);

export function Form< Name extends ActionName >( {
	action,
	fields,
	values,
	fixedInput,
	prepare = ( all ) => all,
	refreshes = [],
	findField = ( path ) => path.replace( '.', ':' ),
	submitLabel,
	onFinished,
	onRefused,
	onCancel,
	hasOtherParts = false,
	children,
}: FormProps< Name > ) {
	const first = getFirstValues( fields, values );
	const form = useForm< Values >( { defaultValues: first } );
	const versions = useVersion(
		form,
		first,
		Number( fixedInput?.version ?? 0 ),
		hasOtherParts
	);
	const change = useChange( action, {
		refreshes,
		onFinished: ( output ) => {
			versions.finish();
			onFinished( output );
		},
	} );
	const [ isComplete, setComplete ] = useState( false );
	const current = form.watch();
	const shown = fields.filter(
		( field ) => ! field.isShown || field.isShown( current )
	);
	const hasDifferences = Object.keys( versions.differences ).length > 0;
	const hasExtra = shown.some( ( { isExtra } ) => isExtra );
	const wrongFields = shown.filter(
		( { name } ) => name in form.formState.errors
	);

	/** What the server found wrong in fields that this form does not show. */
	const hidden = Object.entries(
		change.error instanceof ActionError ? change.error.fields : {}
	).filter(
		( [ path ] ) =>
			! shown.some( ( { name } ) => name === findField( path ) )
	);

	const submit = form.handleSubmit( ( all ) => {
		const visible = Object.fromEntries(
			shown.map( ( { name } ) => [ name, all[ name ]! ] )
		);
		const input = {
			...fixedInput,
			...( fixedInput?.version !== undefined && {
				version: versions.version,
			} ),
			...dropMissingNumbers( prepare( visible ) ),
		} as ActionInput< Name >;
		change.mutate( input, {
			onError: ( error ) => {
				if ( ! ( error instanceof ActionError ) ) {
					return;
				}
				if ( onRefused?.( error, input ) ) {
					change.reset();
					return;
				}
				const saved = error.details.current as
					Record< string, unknown > | undefined;
				if (
					saved &&
					! hasOtherParts &&
					// Only when the fields hold what the record holds.
					Object.entries( visible ).every(
						( [ name, value ] ) =>
							name in saved &&
							( input as Record< string, unknown > )[ name ] ===
								value
					)
				) {
					versions.join(
						Object.fromEntries(
							Object.keys( visible ).map( ( name ) => [
								name,
								convertLike( first[ name ], saved[ name ] ),
							] )
						),
						Number( error.details.current_version )
					);
					change.reset();
					return;
				}
				const wrong = Object.entries( error.fields ).map(
					( [ name, message ] ) =>
						[ findField( name ), message ] as const
				);
				wrong.forEach( ( [ name, message ], index ) =>
					form.setError(
						name,
						{ message },
						{ shouldFocus: index === 0 }
					)
				);
				if (
					fields.some(
						( { name, isExtra } ) =>
							isExtra &&
							wrong.some( ( [ field ] ) => field === name )
					)
				) {
					setComplete( true );
				}
			},
		} );
	} );

	return (
		<form
			noValidate
			onSubmit={ ( event ) => void submit( event ) }
			className="grid gap-4"
		>
			{ wrongFields.length > 1 && shown.length > LONG_FORM && (
				<Notice tone="danger">
					<p className="font-semibold">
						{ __( 'Please look at these fields:', 'pressylo' ) }
					</p>
					<ul>
						{ wrongFields.map( ( { name, label } ) => (
							<li key={ name }>
								<button
									type="button"
									className="min-h-8 text-start underline"
									onClick={ () => form.setFocus( name ) }
								>
									{ label }
								</button>
							</li>
						) ) }
					</ul>
				</Notice>
			) }
			<div className="grid gap-4 sm:grid-cols-2">
				{ shown
					.filter( ( { isExtra } ) => isComplete || ! isExtra )
					.map( ( field ) => (
						<Controller
							key={ field.name }
							control={ form.control }
							name={ field.name }
							rules={ {
								validate: ( value ) =>
									! field.isRequired ||
									String( value ).trim() !== '' ||
									__(
										'Please fill in this field.',
										'pressylo'
									),
							} }
							render={ ( { field: input, fieldState } ) => (
								<Fragment>
									{ field.heading && (
										<h2 className="mt-2 border-b border-line pb-1.5 text-[15px] font-semibold sm:col-span-2">
											{ field.heading }
										</h2>
									) }
									<div
										ref={ input.ref }
										tabIndex={ -1 }
										className={ joinClasses(
											'min-w-0 outline-none empty:hidden',
											! field.isHalf && 'sm:col-span-2'
										) }
									>
										<FormInput
											field={ field }
											value={ input.value! }
											values={ current }
											error={ fieldState.error?.message }
											onChange={ input.onChange }
											onOther={ ( name, value ) =>
												form.setValue( name, value, {
													shouldDirty: true,
												} )
											}
											onBlur={ input.onBlur }
										/>
									</div>
								</Fragment>
							) }
						/>
					) ) }
			</div>
			{ hasExtra && ! isComplete && (
				<div>
					<Button
						kind="quiet"
						className="-ms-3.5"
						onPress={ () => setComplete( true ) }
					>
						{ __( 'More fields', 'pressylo' ) }
					</Button>
				</div>
			) }
			{ children }
			{ hasDifferences && (
				<DifferenceList
					fields={ fields
						.filter( ( { name } ) => name in versions.differences )
						.map( ( field ) => ( {
							name: field.name,
							label: field.label,
							own: writeValue( field, current[ field.name ] ),
							other: writeValue(
								field,
								versions.differences[ field.name ]
							),
						} ) ) }
					onDecide={ versions.decide }
				/>
			) }
			{ change.error && ! hasDifferences && (
				// Beside the button: there people look after they pressed it.
				<Notice tone="danger">
					<p>{ change.error.message }</p>
					{ hidden.map( ( [ name, message ] ) => (
						<p key={ name }>{ message }</p>
					) ) }
				</Notice>
			) }
			<ActionRow>
				{ onCancel && (
					<Button
						onPress={ onCancel }
						isDisabled={ change.isPending }
					>
						{ __( 'Cancel', 'pressylo' ) }
					</Button>
				) }
				<Button
					kind="main"
					type="submit"
					isPending={ change.isPending }
					isDisabled={ hasDifferences }
				>
					{ submitLabel }
				</Button>
			</ActionRow>
		</form>
	);
}
