import { type LucideIcon, Upload } from 'lucide-react';
import { useRef } from 'react';
import { Button, type ButtonKind } from './button';

/** A button that asks for a file. */
export function FileButton( {
	children,
	accept,
	icon = Upload,
	kind = 'normal',
	isPending = false,
	isMultiple = false,
	onChoose,
}: {
	children: string;
	/** E.g. "image/png,image/jpeg". */
	accept: string;
	icon?: LucideIcon;
	kind?: ButtonKind;
	isPending?: boolean;
	/** Several files can be chosen at once. */
	isMultiple?: boolean;
	onChoose: ( file: File, all: File[] ) => void;
} ) {
	const field = useRef< HTMLInputElement >( null );
	return (
		<>
			<Button
				icon={ icon }
				kind={ kind }
				isPending={ isPending }
				onPress={ () => field.current?.click() }
			>
				{ children }
			</Button>
			<input
				ref={ field }
				type="file"
				accept={ accept }
				multiple={ isMultiple }
				aria-label={ children }
				tabIndex={ -1 }
				className="hidden"
				onChange={ ( event ) => {
					const files = [ ...( event.target.files ?? [] ) ];
					const [ file ] = files;
					// So the same file can be chosen again.
					event.target.value = '';
					if ( file ) {
						onChoose( file, files );
					}
				} }
			/>
		</>
	);
}
