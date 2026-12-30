/**
 * Passkeys: the browser works with bytes, the server with Base64URL.
 */
const decode = ( text: string ) =>
	Uint8Array.from(
		atob( text.replaceAll( '-', '+' ).replaceAll( '_', '/' ) ),
		( letter ) => letter.charCodeAt( 0 )
	);

const encode = ( bytes: ArrayBuffer ) =>
	btoa( String.fromCharCode( ...new Uint8Array( bytes ) ) )
		.replaceAll( '+', '-' )
		.replaceAll( '/', '_' )
		.replaceAll( '=', '' );

export const hasPasskeys = () => 'PublicKeyCredential' in window;

/** The person closed the window of the browser. That is no failure. */
export const isCanceled = ( error: unknown ) =>
	error instanceof DOMException &&
	[ 'NotAllowedError', 'AbortError' ].includes( error.name );

interface CreationOptions extends Omit<
	PublicKeyCredentialCreationOptions,
	'challenge' | 'user' | 'excludeCredentials'
> {
	challenge: string;
	user: { id: string; name: string; displayName: string };
	excludeCredentials: Array< { type: 'public-key'; id: string } >;
}

/**
 * Makes a new passkey on this device.
 *
 * @param options From the server.
 */
export async function createPasskey( options: Record< string, unknown > ) {
	const { challenge, user, excludeCredentials, ...others } =
		options as unknown as CreationOptions;
	const credential = ( await navigator.credentials.create( {
		publicKey: {
			...others,
			challenge: decode( challenge ),
			user: { ...user, id: decode( user.id ) },
			excludeCredentials: excludeCredentials.map( ( { type, id } ) => ( {
				type,
				id: decode( id ),
			} ) ),
		},
	} ) ) as PublicKeyCredential;
	const response = credential.response as AuthenticatorAttestationResponse;
	return {
		client_data_json: encode( response.clientDataJSON ),
		attestation_object: encode( response.attestationObject ),
	};
}

/**
 * Lets the person choose a passkey and signs with it.
 *
 * @param options From the server.
 */
export async function signWithPasskey( options: Record< string, unknown > ) {
	const { challenge, ...others } = options as unknown as Omit<
		PublicKeyCredentialRequestOptions,
		'challenge'
	> & { challenge: string };
	const credential = ( await navigator.credentials.get( {
		publicKey: { ...others, challenge: decode( challenge ) },
	} ) ) as PublicKeyCredential;
	const response = credential.response as AuthenticatorAssertionResponse;
	return {
		credential_id: credential.id,
		client_data_json: encode( response.clientDataJSON ),
		authenticator_data: encode( response.authenticatorData ),
		signature: encode( response.signature ),
	};
}
