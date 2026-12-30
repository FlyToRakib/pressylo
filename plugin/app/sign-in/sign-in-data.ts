import { ActionError } from '../packages/data/src/action-error';
import { sendRequest } from '../packages/data/src/request';
import type { SignInStart } from '../packages/data/src/start';

const start = window.pressyloStart as SignInStart;

export function getSignInStart() {
	const { search, pathname } = window.location;
	const address = new URLSearchParams( search ).get( 'pressylo' ) ?? pathname;
	return {
		...start,
		/** The part behind "login", e.g. "forgot-password". */
		path: address.match( /\/login\/([a-z-]+)/ )?.[ 1 ] ?? '',
	};
}

/**
 * Address of another page before the Newsroom.
 *
 * @param path E.g. "login/forgot-password".
 */
export function getPageUrl( path: string ) {
	const url = new URL( start.newsroom_url );
	if ( start.has_nice_addresses ) {
		url.pathname += `/${ path }`;
	} else {
		url.searchParams.set(
			'pressylo',
			`${ url.searchParams.get( 'pressylo' ) }/${ path }`
		);
	}
	const language = new URLSearchParams( window.location.search ).get(
		'language'
	);
	if ( language ) {
		url.searchParams.set( 'language', language );
	}
	return url.href;
}

/** The secret in a link stands behind "#", so no server ever logs it. */
export const readToken = () =>
	new URLSearchParams( window.location.hash.slice( 1 ) ).get( 'token' ) ?? '';

/** Opens the page that the person wanted at first. */
export function openNewsroom() {
	const { return_path: path, newsroom_url: url } = start;
	const { hash } = window.location;
	if ( start.return_url ) {
		window.location.assign( start.return_url );
		return;
	}
	window.location.assign(
		start.has_nice_addresses && path
			? `${ url }/${ path }${ hash }`
			: url + ( start.has_nice_addresses ? '' : hash )
	);
}

/**
 * Sends one of the public requests.
 *
 * @param route E.g. "/sign-in".
 * @param input What to send.
 */
export async function send< Answer = { status: string } >(
	route: string,
	input: Record< string, unknown >
): Promise< Answer > {
	const url = new URL( start.rest_url );
	if ( url.searchParams.has( 'rest_route' ) ) {
		url.searchParams.set(
			'rest_route',
			url.searchParams.get( 'rest_route' ) + route
		);
	} else {
		url.pathname += route;
	}
	return sendRequest< Answer >( url.href, {
		method: 'POST',
		headers: { 'Content-Type': 'application/json' },
		body: JSON.stringify( input ),
	} );
}

export const readFields = ( error: unknown ) =>
	error instanceof ActionError ? error.fields : {};
