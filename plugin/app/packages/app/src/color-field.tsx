import { TextField } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';

const COLOR = /^#[0-9a-f]{6}$/i;

/** A color, typed or chosen. */
export function ColorField( {
	label,
	help,
	value,
	error,
	onChange,
}: {
	label: string;
	help?: string;
	value: string;
	error: string | undefined;
	onChange: ( color: string ) => void;
} ) {
	const isColor = COLOR.test( value );
	return (
		<div className="grid content-start gap-2">
			<div className="flex items-start gap-3">
				<TextField
					label={ label }
					value={ value }
					onChange={ onChange }
					error={
						error ??
						( isColor
							? undefined
							: __( 'Write it like #B80000.', 'pressylo' ) )
					}
					maxLength={ 7 }
					className="w-40"
				/>
				<input
					type="color"
					aria-label={ __( 'Choose a color', 'pressylo' ) }
					value={ isColor ? value : '#b80000' }
					onChange={ ( event ) => onChange( event.target.value ) }
					className="mt-6 h-11 w-16 cursor-pointer rounded-md border border-line-strong bg-card p-1 md:h-9"
				/>
			</div>
			{ help && <p className="text-muted">{ help }</p> }
		</div>
	);
}
