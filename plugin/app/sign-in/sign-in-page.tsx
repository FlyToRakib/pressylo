import { __ } from '@wordpress/i18n';
import { KeyRound } from 'lucide-react';
import { useState } from 'react';
import {
	hasPasskeys,
	isCanceled,
	signWithPasskey,
} from '../packages/data/src/passkeys';
import {
	Field,
	LINK,
	Message,
	PageButton,
	PageForm,
	PasswordInput,
	Title,
	useSending,
} from './parts';
import { SecondStep, type SecondStepStart } from './second-step';
import { getPageUrl, openNewsroom, send } from './sign-in-data';

type Answer = SecondStepStart | { status: 'signed_in' };

function PasskeyButton( { isRemembered }: { isRemembered: boolean } ) {
	const { isPending, error, run } = useSending();
	if ( ! hasPasskeys() ) {
		return null;
	}
	const signIn = () =>
		run( async () => {
			const { options } = await send< {
				options: Record< string, unknown >;
			} >( '/sign-in/passkey-challenge', {} );
			try {
				await send( '/sign-in/passkey', {
					...( await signWithPasskey( options ) ),
					is_remembered: isRemembered,
				} );
			} catch ( problem ) {
				if ( isCanceled( problem ) ) {
					return;
				}
				throw problem;
			}
			openNewsroom();
		} );
	return (
		<>
			<div
				aria-hidden
				className="flex items-center gap-3 text-[13px] text-muted before:h-px before:flex-1 before:bg-line after:h-px after:flex-1 after:bg-line"
			>
				{ __( 'or', 'pressylo' ) }
			</div>
			{ error && <Message tone="danger">{ error.message }</Message> }
			<PageButton isPending={ isPending } onClick={ () => void signIn() }>
				{ ! isPending && <KeyRound size={ 16 } aria-hidden /> }
				{ __( 'Sign in with a passkey', 'pressylo' ) }
			</PageButton>
		</>
	);
}

export function SignIn( { isSessionExpired }: { isSessionExpired: boolean } ) {
	const [ identifier, setIdentifier ] = useState( '' );
	const [ password, setPassword ] = useState( '' );
	const [ isRemembered, setRemembered ] = useState( false );
	const [ secondStep, setSecondStep ] = useState< SecondStepStart | null >(
		null
	);
	const { isPending, error, run } = useSending();
	if ( secondStep ) {
		return (
			<SecondStep
				start={ secondStep }
				onBack={ () => {
					setSecondStep( null );
					setPassword( '' );
				} }
			/>
		);
	}
	const signIn = () =>
		run( async () => {
			const answer = await send< Answer >( '/sign-in', {
				identifier,
				password,
				is_remembered: isRemembered,
			} );
			if ( answer.status === 'second_step' ) {
				setSecondStep( answer as SecondStepStart );
			} else {
				openNewsroom();
			}
		} );
	return (
		<>
			<Title>{ __( 'Sign in', 'pressylo' ) }</Title>
			{ isSessionExpired && ! error && (
				<Message tone="info">
					{ __(
						'You were away for a while, so we signed you out. Please sign in again.',
						'pressylo'
					) }
				</Message>
			) }
			{ error && <Message tone="danger">{ error.message }</Message> }
			<PageForm onSubmit={ () => void signIn() }>
				<Field
					label={ __( 'Email or username', 'pressylo' ) }
					value={ identifier }
					onChange={ setIdentifier }
					autoComplete="username webauthn"
					autoCapitalize="none"
					spellCheck={ false }
					maxLength={ 190 }
					required
					// The only thing to do on this page.

					autoFocus
				/>
				<PasswordInput
					label={ __( 'Password', 'pressylo' ) }
					value={ password }
					onChange={ setPassword }
					autoComplete="current-password"
					required
				/>
				<div className="flex flex-wrap items-center justify-between gap-x-4">
					<label
						htmlFor="stay-signed-in"
						className="flex min-h-11 items-center gap-2"
					>
						<input
							id="stay-signed-in"
							type="checkbox"
							checked={ isRemembered }
							onChange={ ( event ) =>
								setRemembered( event.target.checked )
							}
							className="size-4.5 accent-accent"
						/>
						{ __( 'Stay signed in', 'pressylo' ) }
					</label>
					<a
						href={ getPageUrl( 'login/forgot-password' ) }
						className={ LINK }
					>
						{ __( 'Forgot your password?', 'pressylo' ) }
					</a>
				</div>
				<PageButton type="submit" isMain isPending={ isPending }>
					{ __( 'Sign in', 'pressylo' ) }
				</PageButton>
			</PageForm>
			<PasskeyButton isRemembered={ isRemembered } />
		</>
	);
}
