/**
 * Runs actions of the server for the person who is signed in.
 */
import { ActionError } from './action-error';
import type { ActionTypes } from './action-types';
import { sendRequest } from './request';
import { getStart } from './start';

export type ActionName = keyof ActionTypes;
export type ActionInput< Name extends ActionName > =
	ActionTypes[ Name ][ 'input' ];
export type ActionOutput< Name extends ActionName > =
	ActionTypes[ Name ][ 'output' ];

export interface ActionReference< Name extends ActionName > {
	name: Name;
	method: ActionTypes[ Name ][ 'method' ];
	/** Below the address of the API, e.g. "/platform/save-view". */
	route: string;
	/** Nobody else reads the answer, so it is in the language of the person. */
	isPersonal?: boolean;
}

/**
 * Names an action where it is used. The method is compared with the server's
 * own list, so a wrong one is noticed while building.
 *
 * @param name       E.g. "accounts.invite_staff".
 * @param method     HTTP method.
 * @param isPersonal Whether only this person reads the answer.
 */
export const defineAction = < Name extends ActionName >(
	name: Name,
	method: ActionTypes[ Name ][ 'method' ],
	isPersonal = false
): ActionReference< Name > => ( {
	name,
	method,
	route: `/${ name.replace( '.', '/' ).replaceAll( '_', '-' ) }`,
	isPersonal,
} );

/** Questions to the person that a request may need. */
interface RequestQuestions {
	/** Resolves when the person has signed in again. */
	askSignIn: () => Promise< void >;
	/** Resolves when the person has proven who they are. */
	askConfirmation: () => Promise< void >;
}
let questions: RequestQuestions | null = null;
export const setRequestQuestions = ( answers: RequestQuestions | null ) => {
	questions = answers;
};

let requestKey = '';
/** Gets a new key from the server. False when nobody is signed in. */
export async function renewRequestKey(): Promise< boolean > {
	try {
		const { newsroom_url: url } = getStart();
		const { key } = await sendRequest< { key: string } >(
			`${ url }/request-key`,
			{ cache: 'no-store' }
		);
		requestKey = key;
		return true;
	} catch ( error ) {
		if ( error instanceof ActionError && error.status === 401 ) {
			return false;
		}
		throw error;
	}
}

/**
 * Complete address of a route.
 *
 * @param path E.g. "/platform/get-updates".
 */
export function createAddress( path: string ): URL {
	// The address has a "?" already on websites without nice addresses.
	const url = new URL( getStart().rest_url );
	if ( url.searchParams.has( 'rest_route' ) ) {
		url.searchParams.set(
			'rest_route',
			url.searchParams.get( 'rest_route' ) + path
		);
	} else {
		url.pathname += path;
	}
	return url;
}

function createRequest(
	{ method, route, isPersonal }: ActionReference< ActionName >,
	input: Record< string, unknown >
) {
	const url = createAddress( route );
	// Lists are in the language of the person. Whatever is saved or sent to
	// others is written in the language of the website.
	if ( method === 'GET' || isPersonal ) {
		url.searchParams.set( '_locale', 'user' );
	}
	if ( method !== 'GET' ) {
		return { url, body: JSON.stringify( input ) };
	}
	for ( const [ name, value ] of Object.entries( input ) ) {
		if ( value === undefined || value === null || value === '' ) {
			continue;
		}
		if ( typeof value === 'object' && ! Array.isArray( value ) ) {
			for ( const [ key, part ] of Object.entries( value ) ) {
				if ( part !== undefined && part !== '' ) {
					url.searchParams.set(
						`${ name }[${ key }]`,
						String( part )
					);
				}
			}
		} else {
			url.searchParams.set( name, String( value ) );
		}
	}
	return { url, body: undefined };
}

/**
 * Runs an action. When the session has ended or a confirmation is needed, the
 * person is asked, and then the same request goes on. Nothing that was typed
 * is lost.
 *
 * @param action            The action.
 * @param input             Its input.
 * @param options           More.
 * @param options.signal    Stops the request.
 * @param options.key       Same key for the same work: the server does it once.
 * @param options.keepalive The request goes on when the page is closed.
 */
export async function runAction< Name extends ActionName >(
	action: ActionReference< Name >,
	input: ActionInput< Name >,
	options: { signal?: AbortSignal; key?: string; keepalive?: boolean } = {}
): Promise< ActionOutput< Name > > {
	const { url, body } = createRequest(
		action,
		input as Record< string, unknown >
	);
	const key = options.key ?? crypto.randomUUID();
	return withRequestKey( ( headers ) =>
		sendRequest< ActionOutput< Name > >( url.href, {
			method: action.method,
			body,
			keepalive: options.keepalive,
			...( options.signal && { signal: options.signal } ),
			headers: {
				...headers,
				...( body !== undefined && {
					'Content-Type': 'application/json',
					'Idempotency-Key': key,
				} ),
			},
		} )
	);
}

/**
 * Sends something with the key of the session, and again after a problem was
 * solved.
 *
 * @param send Sends it with these headers.
 */
export async function withRequestKey< Output >(
	send: ( headers: Record< string, string > ) => Promise< Output >
): Promise< Output > {
	requestKey ||= getStart().request_key;
	for ( let attempt = 1; ; attempt++ ) {
		try {
			return await send( { 'X-WP-Nonce': requestKey } );
		} catch ( error ) {
			if (
				attempt > 3 ||
				! ( error instanceof ActionError ) ||
				! ( await solveProblem( error ) )
			) {
				throw error;
			}
		}
	}
}

/**
 * Tries to remove what stopped a request.
 *
 * @param error What the server said.
 * @return Whether the request should be sent again.
 */
async function solveProblem( error: ActionError ): Promise< boolean > {
	if ( error.code === 'step_up_required' && questions ) {
		await questions.askConfirmation();
		return true;
	}
	if (
		error.code !== 'rest_cookie_invalid_nonce' &&
		error.status !== 401 &&
		error.code !== 'second_step_required'
	) {
		return false;
	}
	// The key was old, or the person is signed out. Only asking tells which.
	if (
		error.code === 'rest_cookie_invalid_nonce' &&
		( await renewRequestKey() )
	) {
		return true;
	}
	if ( ! questions ) {
		return false;
	}
	await questions.askSignIn();
	await renewRequestKey();
	return true;
}
