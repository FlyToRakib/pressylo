import { RadioField } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { useState } from 'react';

const DARK_RULE = '(prefers-color-scheme: dark)';

/** An email as people see it: on a phone or a computer, light or dark. */
export function EmailFrame( { page }: { page: string } ) {
	const [ size, setSize ] = useState( 'computer' );
	const [ mode, setMode ] = useState( 'light' );
	return (
		<div className="grid gap-3">
			<div className="flex flex-wrap gap-x-8 gap-y-2">
				<RadioField
					label={ __( 'Size', 'pressylo' ) }
					value={ size }
					onChange={ setSize }
					choices={ [
						{
							value: 'computer',
							label: __( 'Computer', 'pressylo' ),
						},
						{ value: 'phone', label: __( 'Phone', 'pressylo' ) },
					] }
				/>
				<RadioField
					label={ __( 'Look', 'pressylo' ) }
					value={ mode }
					onChange={ setMode }
					choices={ [
						{ value: 'light', label: __( 'Light', 'pressylo' ) },
						{ value: 'dark', label: __( 'Dark', 'pressylo' ) },
					] }
				/>
			</div>
			<iframe
				title={ __( 'Preview', 'pressylo' ) }
				sandbox=""
				// The look of this computer does not matter here.
				srcDoc={ page.replaceAll(
					DARK_RULE,
					mode === 'dark' ? 'all' : 'not all'
				) }
				className={ `h-96 rounded-md border border-line bg-white ${
					size === 'phone' ? 'w-[375px] max-w-full' : 'w-full'
				}` }
			/>
		</div>
	);
}
