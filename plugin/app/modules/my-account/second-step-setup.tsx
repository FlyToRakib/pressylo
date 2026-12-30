import { defineAction, useChange } from '@pressylo/data';
import {
	ActionRow,
	Button,
	Dialog,
	getButtonClasses,
	Notice,
	Skeleton,
	TextField,
} from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { QRCodeSVG } from 'qrcode.react';
import { useEffect, useRef, useState } from 'react';
import type { Method } from './second-step-card';

const addMethod = defineAction( 'accounts.add_second_step', 'POST' );
const confirmMethod = defineAction( 'accounts.confirm_second_step', 'POST' );

const AppInstructions = ( {
	added,
}: {
	added: { secret: string; address: string };
} ) => (
	<>
		<p>
			{ __(
				'Open your authenticator app and scan this code. Any app works, e.g. Google Authenticator or Microsoft Authenticator.',
				'pressylo'
			) }
		</p>
		{ /* Always dark on white: a camera cannot read it the other way round. */ }
		<QRCodeSVG
			value={ added.address }
			title={ __( 'Code for the camera of your app', 'pressylo' ) }
			size={ 208 }
			marginSize={ 3 }
			className="mx-auto rounded-md"
		/>
		<a href={ added.address } className={ getButtonClasses() }>
			{ __( 'The app is on this phone', 'pressylo' ) }
		</a>
		<details>
			<summary className="cursor-pointer text-muted">
				{ __( 'Enter the key by hand', 'pressylo' ) }
			</summary>
			<p
				dir="ltr"
				className="mt-2 rounded-md bg-sunken px-3 py-2 font-mono break-all select-all"
			>
				{ added.secret.replace( /(.{4})/g, '$1 ' ) }
			</p>
		</details>
	</>
);

const getTitles = (): Record< Method, string > => ( {
	authenticator_app: __( 'Set up an authenticator app', 'pressylo' ),
	email_code: __( 'Set up codes by email', 'pressylo' ),
} );

export function SecondStepSetup( {
	method,
	onClose,
	onFinished,
}: {
	method: Method;
	onClose: () => void;
	onFinished: ( recoveryCodes: string[] ) => void;
} ) {
	const [ code, setCode ] = useState( '' );
	const add = useChange( addMethod );
	const confirm = useChange( confirmMethod, {
		onFinished: ( { recovery_codes: codes } ) => onFinished( codes ),
	} );
	const isStarted = useRef( false );
	useEffect( () => {
		// React starts effects twice while developing.
		if ( ! isStarted.current ) {
			isStarted.current = true;
			add.mutate( { method } );
		}
	}, [ add, method ] );
	return (
		<Dialog title={ getTitles()[ method ] } isOpen onClose={ onClose }>
			{ add.error && (
				<Notice tone="danger">{ add.error.message }</Notice>
			) }
			{ add.isPending && <Skeleton /> }
			{ add.data && (
				<form
					className="grid gap-4"
					onSubmit={ ( event ) => {
						event.preventDefault();
						confirm.mutate( { method, code } );
					} }
				>
					{ method === 'authenticator_app' ? (
						<AppInstructions added={ add.data } />
					) : (
						<p>
							{ __(
								'We have sent a code to your email address.',
								'pressylo'
							) }
						</p>
					) }
					<TextField
						label={ __( 'Code', 'pressylo' ) }
						value={ code }
						onChange={ setCode }
						inputMode="numeric"
						autoComplete="one-time-code"
						maxLength={ 10 }
						error={ confirm.error?.message }
						isRequired
					/>
					<ActionRow>
						<Button onPress={ onClose }>
							{ __( 'Cancel', 'pressylo' ) }
						</Button>
						<Button
							kind="main"
							type="submit"
							isPending={ confirm.isPending }
							isDisabled={ code.trim().length < 6 }
						>
							{ __( 'Switch on', 'pressylo' ) }
						</Button>
					</ActionRow>
				</form>
			) }
		</Dialog>
	);
}
