/**
 * Connecting accounts at other services: fields for their keys, and the way
 * back after a person has signed in there.
 */
import { ActionError, type ActionReference, useChange } from '@pressylo/data';
import { PasswordField, TextField } from '@pressylo/ui';
import { useNavigate } from '@tanstack/react-router';
import { useEffect, useRef } from 'react';

interface KeyField {
	name: string;
	label: string;
	help: string;
	is_secret: boolean;
	is_required?: boolean;
}

export function KeyFields( {
	fields,
	values,
	errors,
	onChange,
}: {
	fields: KeyField[];
	values: Record< string, string >;
	errors: Record< string, string >;
	onChange: ( values: Record< string, string > ) => void;
} ) {
	return fields.map(
		( {
			name,
			label,
			help,
			is_secret: isSecret,
			is_required: isRequired = true,
		} ) => {
			const shared = {
				label,
				help,
				isRequired,
				value: values[ name ] ?? '',
				error: errors[ name ],
				onChange: ( value: string ) =>
					onChange( { ...values, [ name ]: value } ),
			};
			return isSecret ? (
				<PasswordField key={ name } autoComplete="off" { ...shared } />
			) : (
				<TextField key={ name } maxLength={ 2000 } { ...shared } />
			);
		}
	);
}

/**
 * The service has sent the person back to this page.
 *
 * @param action     Takes the code of the service.
 * @param path       This page, without the code.
 * @param onFinished Says that it is done.
 * @return What went wrong, in words. Empty otherwise.
 */
export function useSignInReturn<
	Name extends
		| 'platform.finish_email_sign_in'
		| 'social_publishing.finish_account_sign_in',
>(
	action: ActionReference< Name >,
	path: string,
	onFinished: () => void
): string {
	const navigate = useNavigate();
	const isStarted = useRef( false );
	const leave = () => void navigate( { to: path, replace: true } );
	const finish = useChange( action, {
		onFinished: () => {
			onFinished();
			leave();
		},
	} );
	useEffect( () => {
		const values = new URLSearchParams( window.location.search );
		const code = values.get( 'code' );
		const state = values.get( 'state' );
		if ( code && state && ! isStarted.current ) {
			isStarted.current = true;
			finish.mutate( { code, state } as never, { onError: leave } );
		}
	} );
	const { error } = finish;
	return (
		( error instanceof ActionError && error.fields.code ) ||
		error?.message ||
		''
	);
}
