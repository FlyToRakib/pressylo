/**
 * Leads one address to another.
 */
import { Form, type FormField } from '@pressylo/app';
import { Dialog, showMessage } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { createRedirect } from './seo-actions';

export function RedirectDialog( {
	path,
	onClose,
}: {
	path: string;
	onClose: () => void;
} ) {
	const fields: FormField[] = [
		{
			name: 'path',
			label: __( 'Old address', 'pressylo' ),
			kind: 'text',
			isRequired: true,
			maxLength: 2000,
			help: __( 'For example /old-page', 'pressylo' ),
		},
		{
			name: 'status_code',
			label: __( 'What happens', 'pressylo' ),
			kind: 'choice',
			choices: [
				{
					value: '301',
					label: __( 'Leads on for ever', 'pressylo' ),
				},
				{
					value: '302',
					label: __( 'Leads on for some time', 'pressylo' ),
				},
				{
					value: '410',
					label: __( 'The page is gone', 'pressylo' ),
				},
			],
		},
		{
			name: 'target',
			label: __( 'New address', 'pressylo' ),
			kind: 'text',
			maxLength: 2000,
			help: __( 'Empty when the page is gone.', 'pressylo' ),
		},
	];
	return (
		<Dialog
			title={ __( 'New entry', 'pressylo' ) }
			isOpen
			onClose={ onClose }
		>
			<Form
				action={ createRedirect }
				fields={ fields }
				values={ { path, status_code: '301', target: '' } }
				prepare={ ( values ) => ( {
					...values,
					status_code: Number( values.status_code ),
				} ) }
				submitLabel={ __( 'Save', 'pressylo' ) }
				onCancel={ onClose }
				onFinished={ () => {
					showMessage( __( 'Saved.', 'pressylo' ) );
					onClose();
				} }
			/>
		</Dialog>
	);
}
