/**
 * Sends a change of a published article to somebody who decides.
 */
import { useChange } from '@pressylo/data';
import {
	ActionRow,
	Button,
	Dialog,
	Notice,
	showMessage,
	TextField,
} from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { useState } from 'react';
import { submitPendingEdit } from '../workflow/workflow-actions';
import type { Draft } from './use-draft';

export function SuggestDialog( {
	draft,
	onFinished,
	onClose,
}: {
	draft: Draft;
	onFinished: () => void;
	onClose: () => void;
} ) {
	const [ note, setNote ] = useState( '' );
	const submit = useChange( submitPendingEdit, {
		onFinished: () => {
			draft.forget();
			showMessage( __( 'An editor looks at your change.', 'pressylo' ) );
			onFinished();
		},
	} );
	return (
		<Dialog
			title={ __( 'Suggest this change', 'pressylo' ) }
			isOpen
			onClose={ onClose }
		>
			{ submit.error && (
				<Notice tone="danger">{ submit.error.message }</Notice>
			) }
			<p>
				{ __(
					'The website stays as it is until an editor says yes.',
					'pressylo'
				) }
			</p>
			<TextField
				label={ __( 'Why is it better?', 'pressylo' ) }
				value={ note }
				onChange={ setNote }
				rows={ 3 }
				maxLength={ 500 }
			/>
			<ActionRow>
				<Button onPress={ onClose }>
					{ __( 'Cancel', 'pressylo' ) }
				</Button>
				<Button
					kind="main"
					isPending={ submit.isPending }
					onPress={ () => {
						const { headline, standfirst, content } =
							draft.getChanges();
						submit.mutate( {
							...draft.getReference(),
							note,
							...( headline !== undefined && { headline } ),
							...( standfirst !== undefined && { standfirst } ),
							...( content !== undefined && { content } ),
						} );
					} }
				>
					{ __( 'Send', 'pressylo' ) }
				</Button>
			</ActionRow>
		</Dialog>
	);
}
