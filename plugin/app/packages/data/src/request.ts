/**
 * Sends requests to the server, for the app and for the sign-in pages.
 */
import { __ } from '@wordpress/i18n';
import { ActionError, type ErrorAnswer } from './action-error';

const TIME_LIMIT = 60_000;

/**
 * Sends one request. Whatever goes wrong becomes an ActionError.
 *
 * @param url     Complete address.
 * @param options Options of fetch.
 */
export async function fetchFromServer(
	url: string,
	options: RequestInit
): Promise< Response > {
	let response: Response;
	try {
		response = await fetch( url, {
			credentials: 'same-origin',
			signal: AbortSignal.timeout( TIME_LIMIT ),
			...options,
			headers: {
				Accept: 'application/json, */*;q=0.5',
				...options.headers,
			},
		} );
	} catch ( error ) {
		if ( options.signal?.aborted ) {
			throw error;
		}
		throw new ActionError(
			{ code: 'offline' },
			0,
			__(
				'No connection to the server. Please check your internet connection.',
				'pressylo'
			)
		);
	}
	if ( ! response.ok ) {
		throw createError(
			response.status,
			await response.json().catch( () => null )
		);
	}
	return response;
}

/** Mistakes that WordPress words for programmers, sometimes with HTML. */
const TECHNICAL_CODES = [ 'internal_server_error', 'rest_no_route' ];

const createError = ( status: number, answer: ErrorAnswer | null ) =>
	new ActionError(
		TECHNICAL_CODES.includes( answer?.code ?? '' )
			? { code: answer?.code }
			: ( answer ?? {} ),
		status,
		answer?.code === 'rest_no_route'
			? __(
					'This was not found. It may have been removed, or you may not have access.',
					'pressylo'
				)
			: __(
					'The server did not answer correctly. Please try again.',
					'pressylo'
				)
	);

/**
 * Sends one request and reads the answer.
 *
 * @param url     Complete address.
 * @param options Options of fetch.
 */
export async function sendRequest< Output >(
	url: string,
	options: RequestInit
): Promise< Output > {
	const response = await fetchFromServer( url, options );
	const answer = await response.json().catch( () => null );
	if ( answer === null ) {
		// A broken answer with "200" is still a failure of the server.
		throw createError( 502, null );
	}
	return answer;
}
