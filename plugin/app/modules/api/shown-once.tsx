/**
 * A key or secret that nobody can read again later.
 */
import {
	ActionRow,
	Button,
	Notice,
	showMessage,
	TextField,
} from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { Copy } from 'lucide-react';

export function ShownOnce( {
	label,
	value,
	onClose,
}: {
	label: string;
	value: string;
	onClose: () => void;
} ) {
	return (
		<>
			<Notice tone="warning">
				{ __(
					'Copy it now and keep it safe. It is shown only once.',
					'pressylo'
				) }
			</Notice>
			<TextField label={ label } value={ value } onChange={ () => {} } />
			<ActionRow>
				<Button
					icon={ Copy }
					onPress={ () => {
						void navigator.clipboard
							.writeText( value )
							.then( () =>
								showMessage( __( 'Copied.', 'pressylo' ) )
							);
					} }
				>
					{ __( 'Copy', 'pressylo' ) }
				</Button>
				<Button kind="main" onPress={ onClose }>
					{ __( 'Done', 'pressylo' ) }
				</Button>
			</ActionRow>
		</>
	);
}
