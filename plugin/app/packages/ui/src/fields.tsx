/**
 * Fields in which people type. All have a label, a short help and an error
 * that is read aloud.
 */
import { __ } from '@wordpress/i18n';
import { Eye, EyeOff, Search, X } from 'lucide-react';
import { type ReactNode, useContext, useEffect, useState } from 'react';
import {
	Button as AriaButton,
	FieldError,
	Group,
	Input,
	Label,
	NumberField as AriaNumberField,
	NumberFieldStateContext,
	SearchField as AriaSearchField,
	Text,
	TextArea,
	TextField as AriaTextField,
} from 'react-aria-components';
import { joinClasses } from './join-classes';

export interface FieldProps {
	label: string;
	/** Only read aloud, e.g. in a table whose column says what it is. */
	isLabelHidden?: boolean;
	help?: ReactNode;
	error?: string | undefined;
	isRequired?: boolean;
	isDisabled?: boolean;
	name?: string;
	className?: string;
}

export const INPUT_CLASSES =
	'w-full min-w-0 min-h-11 rounded-md border border-line-strong bg-card px-3 py-1.5 text-ink placeholder:text-subtle md:min-h-9 invalid:border-danger data-[invalid]:border-danger disabled:bg-sunken disabled:text-muted';

export function FieldLabel( {
	children,
	isRequired,
	isHidden = false,
}: {
	children: ReactNode;
	isRequired?: boolean | undefined;
	isHidden?: boolean;
} ) {
	return (
		<Label className={ isHidden ? 'sr-only' : 'font-medium' }>
			{ children }
			{ isRequired && (
				<span className="text-danger" aria-hidden>
					{ ' *' }
				</span>
			) }
		</Label>
	);
}

export function FieldNotes( {
	help,
	error,
}: {
	help?: ReactNode;
	error?: string | undefined;
} ) {
	return (
		<>
			{ help && (
				<Text slot="description" className="text-[13px] text-muted">
					{ help }
				</Text>
			) }
			<FieldError className="text-[13px] font-medium text-danger">
				{ error }
			</FieldError>
		</>
	);
}

interface TextFieldProps extends FieldProps {
	value: string;
	onChange: ( value: string ) => void;
	onBlur?: () => void;
	type?: 'text' | 'email' | 'tel' | 'url' | 'time';
	placeholder?: string;
	autoComplete?: string;
	autoFocus?: boolean;
	maxLength?: number;
	inputMode?: 'text' | 'numeric' | 'email' | 'tel' | 'url';
	/** More than one line. */
	rows?: number;
}

export function TextField( {
	label,
	isLabelHidden = false,
	help,
	error,
	rows,
	placeholder,
	className,
	...props
}: TextFieldProps ) {
	return (
		<AriaTextField
			{ ...props }
			isInvalid={ Boolean( error ) }
			validationBehavior="aria"
			className={ joinClasses( 'grid content-start gap-1', className ) }
		>
			<FieldLabel
				isRequired={ props.isRequired }
				isHidden={ isLabelHidden }
			>
				{ label }
			</FieldLabel>
			{ rows ? (
				<TextArea
					rows={ rows }
					placeholder={ placeholder }
					className={ INPUT_CLASSES }
				/>
			) : (
				<Input
					placeholder={ placeholder }
					className={ INPUT_CLASSES }
				/>
			) }
			<FieldNotes help={ help } error={ error } />
		</AriaTextField>
	);
}

export function PasswordField( {
	label,
	help,
	error,
	className,
	...props
}: Omit< TextFieldProps, 'type' | 'rows' > ) {
	const [ isVisible, setVisible ] = useState( false );
	return (
		<AriaTextField
			{ ...props }
			type={ isVisible ? 'text' : 'password' }
			isInvalid={ Boolean( error ) }
			validationBehavior="aria"
			className={ joinClasses( 'grid content-start gap-1', className ) }
		>
			<FieldLabel isRequired={ props.isRequired }>{ label }</FieldLabel>
			<div className="relative">
				<Input
					className={ joinClasses( INPUT_CLASSES, 'pe-11' ) }
					spellCheck="false"
				/>
				<AriaButton
					aria-label={
						isVisible
							? __( 'Hide password', 'pressylo' )
							: __( 'Show password', 'pressylo' )
					}
					onPress={ () => setVisible( ! isVisible ) }
					className="absolute inset-y-0 end-0 grid w-11 place-items-center rounded-md text-muted"
				>
					{ isVisible ? (
						<EyeOff size={ 18 } aria-hidden />
					) : (
						<Eye size={ 18 } aria-hidden />
					) }
				</AriaButton>
			</div>
			<FieldNotes help={ help } error={ error } />
		</AriaTextField>
	);
}

interface NumberFieldProps extends FieldProps {
	value: number;
	onChange: ( value: number ) => void;
	minValue?: number;
	maxValue?: number;
	/** Word behind the number, e.g. "minutes". */
	unit?: string;
	/** Written without a mark between the thousands. */
	isYear?: boolean;
}

/**
 * Tells the value while somebody types. Otherwise a form would only notice
 * the change, and show "Save", after the field was left.
 */
function TypedNumber( {
	value,
	onChange,
	minValue = -Infinity,
	maxValue = Infinity,
}: Pick< NumberFieldProps, 'value' | 'onChange' | 'minValue' | 'maxValue' > ) {
	const typed = useContext( NumberFieldStateContext )?.numberValue ?? NaN;
	useEffect( () => {
		if ( typed !== value && typed >= minValue && typed <= maxValue ) {
			onChange( typed );
		}
		// Only what is typed counts, not a new value from outside.
		// eslint-disable-next-line react-hooks/exhaustive-deps
	}, [ typed ] );
	return null;
}

export function NumberField( {
	label,
	isLabelHidden = false,
	help,
	error,
	unit,
	isYear = false,
	className,
	...given
}: NumberFieldProps ) {
	// No year is 0 for the server, and an empty field for people.
	const props = isYear
		? {
				...given,
				value: given.value || NaN,
				onChange: ( year: number ) => given.onChange( year || 0 ),
			}
		: given;
	return (
		<AriaNumberField
			{ ...props }
			{ ...( isYear && { formatOptions: { useGrouping: false } } ) }
			isInvalid={ Boolean( error ) }
			validationBehavior="aria"
			className={ joinClasses( 'grid content-start gap-1', className ) }
		>
			<TypedNumber { ...props } />
			<FieldLabel
				isRequired={ props.isRequired }
				isHidden={ isLabelHidden }
			>
				{ label }
			</FieldLabel>
			<Group className="flex items-center gap-2">
				<Input className={ joinClasses( INPUT_CLASSES, 'max-w-32' ) } />
				{ unit && <span className="text-muted">{ unit }</span> }
			</Group>
			<FieldNotes help={ help } error={ error } />
		</AriaNumberField>
	);
}

interface SearchFieldProps {
	/** The label, when nothing else is written. */
	placeholder?: string;
	label: string;
	value: string;
	onChange: ( value: string ) => void;
	autoFocus?: boolean;
	className?: string;
}

/** The label is the grey text inside, and is read aloud. */
export function SearchField( {
	label,
	placeholder = label,
	className,
	...props
}: SearchFieldProps ) {
	return (
		<AriaSearchField
			{ ...props }
			aria-label={ label }
			className={ joinClasses( 'group relative', className ) }
		>
			<Search
				size={ 16 }
				aria-hidden
				className="pointer-events-none absolute start-3 top-1/2 -translate-y-1/2 text-subtle"
			/>
			<Input
				placeholder={ placeholder }
				className={ joinClasses(
					INPUT_CLASSES,
					'px-9 [&::-webkit-search-cancel-button]:hidden'
				) }
			/>
			<AriaButton
				aria-label={ __( 'Clear search', 'pressylo' ) }
				className="absolute inset-y-0 end-0 grid w-9 place-items-center text-muted group-data-[empty]:hidden"
			>
				<X size={ 16 } aria-hidden />
			</AriaButton>
		</AriaSearchField>
	);
}
