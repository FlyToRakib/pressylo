/**
 * Which columns of a list a person sees. The first one names the row and
 * always stays.
 */
import { Checkbox, Dialog, IconButton } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { Columns3 } from 'lucide-react';
import { useState } from 'react';
import { usePreferences } from './preferences';

const getName = ( screen: string, key: string ) =>
	`${ screen }.${ key }`.toLowerCase().replace( /[^a-z0-9_.-]/g, '-' );

/**
 * The columns that are shown.
 *
 * @param screen  Name of the list.
 * @param columns All columns.
 */
export function useShownColumns< Column extends { key: string } >(
	screen: string,
	columns: Column[]
) {
	const { hidden_columns: hidden } = usePreferences().preferences;
	return columns.filter(
		( { key }, place ) =>
			place === 0 || ! hidden.includes( getName( screen, key ) )
	);
}

export function ColumnChoice( {
	screen,
	columns,
}: {
	screen: string;
	columns: Array< { key: string; label: string } >;
} ) {
	const { preferences, change } = usePreferences();
	const [ isOpen, setOpen ] = useState( false );
	const hidden = preferences.hidden_columns;
	return (
		<>
			<IconButton
				icon={ Columns3 }
				label={ __( 'Choose the columns', 'pressylo' ) }
				onPress={ () => setOpen( true ) }
			/>
			{ isOpen && (
				<Dialog
					title={ __( 'Columns of this list', 'pressylo' ) }
					isOpen
					onClose={ () => setOpen( false ) }
				>
					<div className="grid">
						{ columns.map( ( { key, label }, place ) => {
							const name = getName( screen, key );
							return (
								<Checkbox
									key={ key }
									isDisabled={ place === 0 }
									isSelected={
										place === 0 || ! hidden.includes( name )
									}
									onChange={ ( isShown ) =>
										change( {
											hidden_columns: isShown
												? hidden.filter(
														( other ) =>
															other !== name
													)
												: [ ...hidden, name ],
										} )
									}
								>
									{ label }
								</Checkbox>
							);
						} ) }
					</div>
				</Dialog>
			) }
		</>
	);
}
