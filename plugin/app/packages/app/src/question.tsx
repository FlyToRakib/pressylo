/**
 * Asks before something serious happens.
 */
import { ActionRow, Button, Dialog, Notice, TextField } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { type ReactNode, useState } from 'react';

interface QuestionProps {
	title: string;
	children: ReactNode;
	confirmLabel: string;
	isPending: boolean;
	error?: Error | null;
	/** Label of a field for the reason, when one can be given. */
	reasonLabel?: string;
	/** False for good news, e.g. the offer of a place. */
	isDanger?: boolean;
	onConfirm: ( reason: string ) => void;
	onClose: () => void;
}

export function Question( {
	title,
	children,
	confirmLabel,
	isPending,
	error,
	reasonLabel,
	isDanger = true,
	onConfirm,
	onClose,
}: QuestionProps ) {
	const [ reason, setReason ] = useState( '' );
	return (
		<Dialog title={ title } isOpen isAlert onClose={ onClose }>
			{ error && <Notice tone="danger">{ error.message }</Notice> }
			<div>{ children }</div>
			{ reasonLabel && (
				<TextField
					label={ reasonLabel }
					value={ reason }
					onChange={ setReason }
					maxLength={ 500 }
				/>
			) }
			<ActionRow>
				<Button onPress={ onClose } isDisabled={ isPending } autoFocus>
					{ __( 'Cancel', 'pressylo' ) }
				</Button>
				<Button
					kind={ isDanger ? 'danger' : 'main' }
					isPending={ isPending }
					onPress={ () => onConfirm( reason ) }
				>
					{ confirmLabel }
				</Button>
			</ActionRow>
		</Dialog>
	);
}
