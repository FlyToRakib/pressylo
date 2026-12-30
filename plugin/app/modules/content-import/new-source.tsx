/**
 * Adds a source. Everything else is set on its own page.
 */
import { Form } from '@pressylo/app';
import { Dialog } from '@pressylo/ui';
import { useNavigate } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import { useState } from 'react';
import { ShownOnce } from '../api/shown-once';
import { createSource } from './import-actions';
import { getRights, getTypes } from './import-names';

export function NewSource( { onClose }: { onClose: () => void } ) {
	const navigate = useNavigate();
	const [ made, setMade ] = useState< { id: number; key: string } | null >(
		null
	);
	const open = ( id: number ) => void navigate( { to: `/imports/${ id }` } );
	return (
		<Dialog
			title={ __( 'New source', 'pressylo' ) }
			isOpen
			onClose={ made ? () => open( made.id ) : onClose }
		>
			{ made ? (
				<ShownOnce
					label={ __( 'Key for the app', 'pressylo' ) }
					value={ made.key }
					onClose={ () => open( made.id ) }
				/>
			) : (
				<Form
					action={ createSource }
					fields={ [
						{
							name: 'source_type',
							label: __( 'What is it?', 'pressylo' ),
							kind: 'radio',
							choices: getTypes(),
						},
						{
							name: 'name',
							label: __( 'Name', 'pressylo' ),
							help: __(
								'Readers see it as the source of the article.',
								'pressylo'
							),
							kind: 'text',
							isRequired: true,
							maxLength: 120,
						},
						{
							name: 'url',
							label: __( 'Address', 'pressylo' ),
							help: __( 'It begins with https://.', 'pressylo' ),
							kind: 'text',
							isShown: ( { source_type: type } ) =>
								type === 'feed' || type === 'api',
						},
						{
							name: 'rights',
							label: __( 'May you print its texts?', 'pressylo' ),
							kind: 'radio',
							choices: getRights(),
						},
					] }
					values={ {
						source_type: 'app',
						name: '',
						url: '',
						rights: 'facts_only',
					} }
					submitLabel={ __( 'Add it', 'pressylo' ) }
					onCancel={ onClose }
					onFinished={ ( { id, key } ) =>
						key ? setMade( { id, key } ) : open( id )
					}
				/>
			) }
		</Dialog>
	);
}
