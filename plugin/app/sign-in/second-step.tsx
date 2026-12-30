import { __ } from '@wordpress/i18n';
import { useState } from 'react';
import {
	Field,
	LINK,
	Message,
	PageButton,
	PageForm,
	Title,
	useSending,
} from './parts';
import { openNewsroom, send } from './sign-in-data';

export interface SecondStepStart {
	status: 'second_step';
	token: string;
	methods: string[];
}

interface Words {
	text: string;
	/** Shown when another way is used now. */
	choose: string;
}

const getWords = (): Record< string, Words > => ( {
	authenticator_app: {
		text: __(
			'Open the authenticator app on your phone and enter the code.',
			'pressylo'
		),
		choose: __( 'Use the authenticator app', 'pressylo' ),
	},
	email_code: {
		text: __( 'Enter the code that we sent you by email.', 'pressylo' ),
		choose: __( 'Send me a code by email', 'pressylo' ),
	},
	recovery_code: {
		text: __(
			'Enter one of the recovery codes that you have saved.',
			'pressylo'
		),
		choose: __( 'Use a recovery code', 'pressylo' ),
	},
} );

const EMAIL_CODE = 'email_code';

export function SecondStep( {
	start,
	onBack,
}: {
	start: SecondStepStart;
	onBack: () => void;
} ) {
	const words = getWords();
	// The recovery codes are for emergencies, so they come last.
	const methods = Object.keys( words ).filter( ( method ) =>
		start.methods.includes( method )
	);
	const [ method, setMethod ] = useState( methods[ 0 ] ?? 'recovery_code' );
	const [ isSent, setSent ] = useState( false );
	const [ code, setCode ] = useState( '' );
	const { isPending, error, run } = useSending();
	const mustSend = method === EMAIL_CODE && ! isSent;

	const sendCode = () =>
		run( async () => {
			await send( '/sign-in/email-code', { token: start.token } );
			setSent( true );
		} );
	const submit = () =>
		run( async () => {
			await send( '/sign-in/second-step', {
				token: start.token,
				method,
				code: code.trim(),
			} );
			openNewsroom();
		} );
	return (
		<>
			<Title
				text={
					mustSend
						? __(
								'We send a code to your email address.',
								'pressylo'
							)
						: words[ method ]?.text
				}
			>
				{ __( 'One more step', 'pressylo' ) }
			</Title>
			{ error && <Message tone="danger">{ error.message }</Message> }
			{ mustSend ? (
				<PageButton
					isMain
					isPending={ isPending }
					onClick={ () => void sendCode() }
				>
					{ __( 'Send the code', 'pressylo' ) }
				</PageButton>
			) : (
				<PageForm onSubmit={ () => void submit() }>
					<Field
						key={ method }
						label={ __( 'Code', 'pressylo' ) }
						value={ code }
						onChange={ setCode }
						inputMode={
							method === 'recovery_code' ? 'text' : 'numeric'
						}
						autoComplete="one-time-code"
						maxLength={ 20 }
						required
						// The step before is gone, so the focus must go somewhere.

						autoFocus
					/>
					<PageButton type="submit" isMain isPending={ isPending }>
						{ __( 'Sign in', 'pressylo' ) }
					</PageButton>
				</PageForm>
			) }
			<div className="grid justify-items-start">
				{ methods
					.filter( ( other ) => other !== method )
					.map( ( other ) => (
						<button
							key={ other }
							type="button"
							onClick={ () => {
								setMethod( other );
								setSent( false );
								setCode( '' );
							} }
							className={ `min-h-11 ${ LINK }` }
						>
							{ words[ other ]!.choose }
						</button>
					) ) }
				{ method === EMAIL_CODE && isSent && (
					<button
						type="button"
						onClick={ () => void sendCode() }
						className={ `min-h-11 ${ LINK }` }
					>
						{ __( 'Send it again', 'pressylo' ) }
					</button>
				) }
				<button
					type="button"
					onClick={ onBack }
					className="min-h-11 text-muted hover:underline"
				>
					{ __( 'Back', 'pressylo' ) }
				</button>
			</div>
		</>
	);
}
