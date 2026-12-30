import { __, sprintf } from '@wordpress/i18n';
import { useState } from 'react';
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
import {
	getPageUrl,
	getSignInStart,
	readFields,
	readToken,
	send,
} from './sign-in-data';

export const BackToSignIn = () => (
	<a href={ getPageUrl( 'login' ) } className={ LINK }>
		{ __( 'Back to sign-in', 'pressylo' ) }
	</a>
);

export function ForgotPassword() {
	const [ identifier, setIdentifier ] = useState( '' );
	const [ isSent, setSent ] = useState( false );
	const { isPending, error, run } = useSending();
	if ( isSent ) {
		return (
			<>
				<Title>
					{ __( 'Please look into your email', 'pressylo' ) }
				</Title>
				<Message tone="success">
					{ __(
						'If there is an account with an email address, we have sent a link to it. The link works for 1 hour.',
						'pressylo'
					) }
				</Message>
				<p className="text-muted">
					{ __(
						'Nothing arrives? Look into the spam folder, or ask an administrator for a new invitation.',
						'pressylo'
					) }
				</p>
				<BackToSignIn />
			</>
		);
	}
	return (
		<>
			<Title
				text={ __(
					'We send you a link with which you choose a new one.',
					'pressylo'
				) }
			>
				{ __( 'Forgot your password?', 'pressylo' ) }
			</Title>
			{ error && <Message tone="danger">{ error.message }</Message> }
			<PageForm
				onSubmit={ () =>
					void run( async () => {
						await send( '/sign-in/password-reset', { identifier } );
						setSent( true );
					} )
				}
			>
				<Field
					label={ __( 'Email or username', 'pressylo' ) }
					value={ identifier }
					onChange={ setIdentifier }
					autoComplete="username"
					autoCapitalize="none"
					spellCheck={ false }
					maxLength={ 190 }
					required
				/>
				<PageButton type="submit" isMain isPending={ isPending }>
					{ __( 'Send the link', 'pressylo' ) }
				</PageButton>
			</PageForm>
			<BackToSignIn />
		</>
	);
}

/** Opened from the emails "reset your password" and "you are invited". */
export function NewPassword() {
	const { password_length: length } = getSignInStart();
	const [ token ] = useState( readToken );
	const [ password, setPassword ] = useState( '' );
	const [ isSaved, setSaved ] = useState( false );
	const { isPending, error, run } = useSending();
	if ( isSaved ) {
		return (
			<>
				<Title>{ __( 'Your password is saved', 'pressylo' ) }</Title>
				<Message tone="success">
					{ __( 'You can sign in with it now.', 'pressylo' ) }
				</Message>
				<PageButton
					isMain
					onClick={ () =>
						window.location.assign( getPageUrl( 'login' ) )
					}
				>
					{ __( 'Sign in', 'pressylo' ) }
				</PageButton>
			</>
		);
	}
	if ( ! token ) {
		return (
			<>
				<Title>{ __( 'This link is not complete', 'pressylo' ) }</Title>
				<p className="text-muted">
					{ __(
						'Please open the link in the email again, or copy all of it.',
						'pressylo'
					) }
				</p>
				<BackToSignIn />
			</>
		);
	}
	const wrongField = readFields( error ).password;
	return (
		<>
			<Title
				text={ __(
					'Nobody else knows it. You are signed out on all devices then.',
					'pressylo'
				) }
			>
				{ __( 'Choose your password', 'pressylo' ) }
			</Title>
			{ error && ! wrongField && (
				<Message tone="danger">{ error.message }</Message>
			) }
			<PageForm
				onSubmit={ () =>
					void run( async () => {
						await send( '/sign-in/new-password', {
							token,
							password,
						} );
						// The secret must not stay in the history of the browser.
						window.history.replaceState(
							null,
							'',
							window.location.pathname + window.location.search
						);
						setSaved( true );
					} )
				}
			>
				<PasswordInput
					label={ __( 'New password', 'pressylo' ) }
					help={ sprintf(
						/* translators: %d: number of characters. */
						__(
							'At least %d characters. Several words in a row are easy to remember.',
							'pressylo'
						),
						length
					) }
					error={ wrongField }
					value={ password }
					onChange={ setPassword }
					autoComplete="new-password"
					minLength={ length }
					required
				/>
				<PageButton type="submit" isMain isPending={ isPending }>
					{ __( 'Save the password', 'pressylo' ) }
				</PageButton>
			</PageForm>
			<BackToSignIn />
		</>
	);
}
