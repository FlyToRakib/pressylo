/**
 * Fields and buttons without a library. They look like those of the Newsroom.
 */
import { __ } from '@wordpress/i18n';
import { Eye, EyeOff, LoaderCircle } from 'lucide-react';
import {
	type ComponentProps,
	type FormEvent,
	type ReactNode,
	useId,
	useState,
} from 'react';
import { joinClasses } from '../packages/ui/src/join-classes';

export const LINK = 'font-semibold text-accent-text hover:underline';

export const Title = ( {
	children,
	text,
}: {
	children: string;
	text?: ReactNode;
} ) => (
	<header>
		<h1 className="text-[22px] leading-tight font-semibold">
			{ children }
		</h1>
		{ text && <p className="mt-1 text-muted">{ text }</p> }
	</header>
);

const TONES = {
	danger: 'bg-danger-subtle text-danger',
	success: 'bg-success-subtle text-success',
	info: 'bg-info-subtle text-info',
};
export function Message( {
	tone,
	children,
}: {
	tone: keyof typeof TONES;
	children: ReactNode;
} ) {
	return (
		<div
			role={ tone === 'danger' ? 'alert' : 'status' }
			className={ joinClasses(
				'rounded-md px-3.5 py-2.5',
				TONES[ tone ]
			) }
		>
			{ children }
		</div>
	);
}

interface FieldProps extends Omit< ComponentProps< 'input' >, 'onChange' > {
	label: string;
	help?: string;
	error?: string | undefined;
	onChange: ( value: string ) => void;
	/** Beside the field, e.g. "show". */
	end?: ReactNode;
}

export function Field( {
	label,
	help,
	error,
	onChange,
	end,
	...props
}: FieldProps ) {
	const id = useId();
	const notes = [ help && `${ id }-help`, error && `${ id }-error` ]
		.filter( Boolean )
		.join( ' ' );
	return (
		<div className="grid gap-1">
			<label htmlFor={ id } className="font-medium">
				{ label }
			</label>
			<div className="relative">
				<input
					{ ...props }
					id={ id }
					aria-describedby={ notes || undefined }
					aria-invalid={ Boolean( error ) }
					onChange={ ( event ) => onChange( event.target.value ) }
					className={ joinClasses(
						'min-h-11 w-full rounded-md border border-line-strong bg-card px-3 py-1.5 text-ink aria-invalid:border-danger',
						end ? 'pe-12' : ''
					) }
				/>
				{ end }
			</div>
			{ help && (
				<p id={ `${ id }-help` } className="text-[13px] text-muted">
					{ help }
				</p>
			) }
			{ error && (
				<p
					id={ `${ id }-error` }
					className="text-[13px] font-medium text-danger"
				>
					{ error }
				</p>
			) }
		</div>
	);
}

export function PasswordInput( props: Omit< FieldProps, 'end' | 'type' > ) {
	const [ isVisible, setVisible ] = useState( false );
	const Icon = isVisible ? EyeOff : Eye;
	return (
		<Field
			{ ...props }
			type={ isVisible ? 'text' : 'password' }
			spellCheck={ false }
			end={
				<button
					type="button"
					onClick={ () => setVisible( ! isVisible ) }
					aria-label={
						isVisible
							? __( 'Hide password', 'pressylo' )
							: __( 'Show password', 'pressylo' )
					}
					className="absolute inset-y-0 end-0 grid w-11 place-items-center rounded-md text-muted"
				>
					<Icon size={ 18 } aria-hidden />
				</button>
			}
		/>
	);
}

export function PageButton( {
	children,
	isMain,
	isPending,
	...props
}: ComponentProps< 'button' > & { isMain?: boolean; isPending?: boolean } ) {
	return (
		<button
			type="button"
			{ ...props }
			disabled={ isPending || props.disabled }
			className={ joinClasses(
				'flex min-h-11 w-full items-center justify-center gap-2 rounded-md border px-4 font-semibold disabled:opacity-60',
				isMain
					? 'border-accent bg-accent text-white hover:bg-accent-hover'
					: 'border-line-strong bg-card text-ink hover:bg-sunken'
			) }
		>
			{ isPending && (
				<LoaderCircle
					size={ 16 }
					aria-hidden
					className="animate-spin"
				/>
			) }
			{ children }
		</button>
	);
}

/** Runs one request at a time and remembers what went wrong. */
export function useSending() {
	const [ isPending, setPending ] = useState( false );
	const [ error, setError ] = useState< Error | null >( null );
	const run = async ( work: () => Promise< void > ) => {
		setPending( true );
		setError( null );
		try {
			await work();
		} catch ( problem ) {
			setError( problem as Error );
		}
		setPending( false );
	};
	return { isPending, error, run };
}

export function PageForm( {
	children,
	onSubmit,
}: {
	children: ReactNode;
	onSubmit: () => void;
} ) {
	return (
		<form
			className="grid gap-4"
			onSubmit={ ( event: FormEvent ) => {
				event.preventDefault();
				onSubmit();
			} }
		>
			{ children }
		</form>
	);
}
