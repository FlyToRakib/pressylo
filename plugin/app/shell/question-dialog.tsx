/**
 * The two dialogs of request-questions.tsx. Most people never see them.
 */
import {
	defineAction,
	getStart,
	renewRequestKey,
	runAction,
} from '@pressylo/data';
import {
	ActionRow,
	Button,
	Dialog,
	getButtonClasses,
	Notice,
	PasswordField,
	TextField,
} from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { useEffect, useRef, useState } from 'react';

const confirmIdentity = defineAction( 'accounts.confirm_identity', 'POST' );

function SignInAgain( { onFinished }: { onFinished: () => void } ) {
	const [ isMissing, setMissing ] = useState( false );
	const check = async () => {
		const isActive = await renewRequestKey().catch( () => false );
		if ( isActive ) {
			onFinished();
		} else {
			setMissing( true );
		}
	};
	const checkRef = useRef( check );
	checkRef.current = check;
	useEffect( () => {
		const look = () => void checkRef.current();
		window.addEventListener( 'focus', look );
		return () => window.removeEventListener( 'focus', look );
	}, [] );
	return (
		<>
			<p>
				{ __(
					'You were signed out, e.g. because you were away for a while. Your work on this page is kept. Sign in in a new tab, then come back here.',
					'pressylo'
				) }
			</p>
			{ isMissing && (
				<Notice tone="warning">
					{ __( 'You are not signed in yet.', 'pressylo' ) }
				</Notice>
			) }
			<ActionRow>
				<Button onPress={ () => void check() }>
					{ __( 'I am signed in', 'pressylo' ) }
				</Button>
				<a
					href={ getStart().sign_out_url }
					target="_blank"
					rel="noreferrer"
					className={ getButtonClasses( 'main' ) }
				>
					{ __( 'Sign in', 'pressylo' ) }
				</a>
			</ActionRow>
		</>
	);
}

function ConfirmIdentity( {
	onFinished,
	onCancel,
}: {
	onFinished: () => void;
	onCancel: () => void;
} ) {
	const hasCode =
		getStart().account.second_steps.includes( 'authenticator_app' );
	const [ method, setMethod ] = useState< 'password' | 'authenticator_app' >(
		'password'
	);
	const [ proof, setProof ] = useState( '' );
	const [ error, setError ] = useState( '' );
	const [ isPending, setPending ] = useState( false );
	const isPassword = method === 'password';

	const submit = async () => {
		setPending( true );
		setError( '' );
		try {
			await runAction( confirmIdentity, { proof, method } );
			onFinished();
		} catch ( problem ) {
			setError( ( problem as Error ).message );
			setPending( false );
		}
	};
	const shared = {
		value: proof,
		onChange: setProof,
		error,
		autoFocus: true,
		isRequired: true,
	};
	return (
		<form
			className="grid gap-4"
			onSubmit={ ( event ) => {
				event.preventDefault();
				void submit();
			} }
		>
			<p>
				{ __(
					'This is an important change. Please show that it is really you.',
					'pressylo'
				) }
			</p>
			{ isPassword ? (
				<PasswordField
					{ ...shared }
					label={ __( 'Your password', 'pressylo' ) }
					autoComplete="current-password"
				/>
			) : (
				<TextField
					{ ...shared }
					label={ __(
						'Code from your authenticator app',
						'pressylo'
					) }
					inputMode="numeric"
					autoComplete="one-time-code"
				/>
			) }
			{ hasCode && (
				<div>
					<Button
						kind="quiet"
						onPress={ () => {
							setMethod(
								isPassword ? 'authenticator_app' : 'password'
							);
							setProof( '' );
							setError( '' );
						} }
					>
						{ isPassword
							? __( 'Use a code instead', 'pressylo' )
							: __( 'Use the password instead', 'pressylo' ) }
					</Button>
				</div>
			) }
			<ActionRow>
				<Button onPress={ onCancel } isDisabled={ isPending }>
					{ __( 'Cancel', 'pressylo' ) }
				</Button>
				<Button
					kind="main"
					type="submit"
					isPending={ isPending }
					isDisabled={ ! proof }
				>
					{ __( 'Confirm', 'pressylo' ) }
				</Button>
			</ActionRow>
		</form>
	);
}

export interface RequestQuestion {
	kind: 'sign-in' | 'confirmation';
	finish: () => void;
	cancel: () => void;
}

export default function QuestionDialog( {
	kind,
	finish,
	cancel,
}: RequestQuestion ) {
	return kind === 'sign-in' ? (
		<Dialog
			title={ __( 'Please sign in again', 'pressylo' ) }
			isOpen
			isDismissable={ false }
			onClose={ cancel }
		>
			<SignInAgain onFinished={ finish } />
		</Dialog>
	) : (
		<Dialog
			title={ __( 'Is it really you?', 'pressylo' ) }
			isOpen
			onClose={ cancel }
		>
			<ConfirmIdentity onFinished={ finish } onCancel={ cancel } />
		</Dialog>
	);
}
