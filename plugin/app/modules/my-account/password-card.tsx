import { defineAction, useChange } from '@pressylo/data';
import {
	ActionRow,
	Button,
	Card,
	Dialog,
	Notice,
	PasswordField,
	showMessage,
} from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { useState } from 'react';

const changePassword = defineAction( 'accounts.change_own_password', 'POST' );

export function PasswordCard() {
	const [ isOpen, setOpen ] = useState( false );
	const [ password, setPassword ] = useState( '' );
	const change = useChange( changePassword, {
		onFinished: () => {
			setOpen( false );
			showMessage(
				__(
					'Your password was changed. All other devices were signed out.',
					'pressylo'
				)
			);
		},
	} );
	return (
		<Card
			title={ __( 'Password', 'pressylo' ) }
			action={
				<Button
					onPress={ () => {
						setPassword( '' );
						change.reset();
						setOpen( true );
					} }
				>
					{ __( 'Change the password', 'pressylo' ) }
				</Button>
			}
		>
			<p className="text-muted">
				{ __(
					'Use a password that you use nowhere else.',
					'pressylo'
				) }
			</p>
			<Dialog
				title={ __( 'Change the password', 'pressylo' ) }
				isOpen={ isOpen }
				onClose={ () => setOpen( false ) }
			>
				<form
					className="grid gap-4"
					onSubmit={ ( event ) => {
						event.preventDefault();
						change.mutate( { password } );
					} }
				>
					{ change.error && (
						<Notice tone="danger">{ change.error.message }</Notice>
					) }
					<PasswordField
						label={ __( 'New password', 'pressylo' ) }
						help={ __(
							'Several words in a row are easy to remember and hard to guess.',
							'pressylo'
						) }
						value={ password }
						onChange={ setPassword }
						autoComplete="new-password"
						isRequired
						autoFocus
					/>
					<ActionRow>
						<Button onPress={ () => setOpen( false ) }>
							{ __( 'Cancel', 'pressylo' ) }
						</Button>
						<Button
							kind="main"
							type="submit"
							isPending={ change.isPending }
							isDisabled={ ! password }
						>
							{ __( 'Save', 'pressylo' ) }
						</Button>
					</ActionRow>
				</form>
			</Dialog>
		</Card>
	);
}
