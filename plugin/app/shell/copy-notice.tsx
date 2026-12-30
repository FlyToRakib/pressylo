/**
 * A copy of the website sends nothing, until somebody says that it is the real
 * one.
 */
import { can, defineAction, useChange } from '@pressylo/data';
import { ActionRow, Button, Dialog, Notice } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { useState } from 'react';

const confirmAddress = defineAction( 'platform.confirm_site_address', 'POST' );

function ConfirmDialog( { onClose }: { onClose: () => void } ) {
	const confirm = useChange( confirmAddress, {
		onFinished: () => window.location.reload(),
	} );
	return (
		<Dialog
			title={ __( 'Is this the live website?', 'pressylo' ) }
			isOpen
			onClose={ onClose }
		>
			{ confirm.error && (
				<Notice tone="danger">{ confirm.error.message }</Notice>
			) }
			<p>
				{ __(
					'Say yes when the website has moved to this address. For a test or a copy, change nothing: otherwise people get messages twice.',
					'pressylo'
				) }
			</p>
			<ActionRow>
				<Button onPress={ onClose }>
					{ __( 'Cancel', 'pressylo' ) }
				</Button>
				<Button
					kind="main"
					isPending={ confirm.isPending }
					onPress={ () => confirm.mutate( {} ) }
				>
					{ __( 'Yes, this is the live website', 'pressylo' ) }
				</Button>
			</ActionRow>
		</Dialog>
	);
}

export default function CopyNotice() {
	const [ isOpen, setOpen ] = useState( false );
	return (
		<Notice
			tone="warning"
			action={
				can( 'manage_settings' ) && (
					<Button onPress={ () => setOpen( true ) }>
						{ __( 'This is the live website', 'pressylo' ) }
					</Button>
				)
			}
		>
			{ __(
				'This is a copy of the website. It sends no messages.',
				'pressylo'
			) }
			{ isOpen && <ConfirmDialog onClose={ () => setOpen( false ) } /> }
		</Notice>
	);
}
