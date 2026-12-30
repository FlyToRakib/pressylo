/**
 * Keeps the program files of the app on the device, so it opens fast. It never
 * keeps personal data: pages and answers of the server are not stored.
 *
 * NewsroomFiles puts "self.pressylo" in front of this file.
 */
const CACHE = `pressylo-${ self.pressylo.version }`;

const isProgramFile = ( request ) =>
	request.method === 'GET' &&
	request.url.startsWith( self.pressylo.buildUrl ) &&
	/\.(js|css|woff2)(\?|$)/.test( request.url );

const escapeText = ( text ) =>
	text.replace( /[&<>"]/g, ( sign ) => `&#${ sign.charCodeAt( 0 ) };` );

function createOfflinePage() {
	const { title, text, retry } = self.pressylo.offline;
	return new Response(
		`<!DOCTYPE html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>${ escapeText( title ) }</title><style>body{display:grid;place-content:center;min-height:90vh;margin:0;padding:24px;font:16px/1.5 system-ui,sans-serif;text-align:center;color-scheme:light dark}a{display:inline-block;padding:10px 18px;border:1px solid;border-radius:8px;color:inherit;text-decoration:none}</style><main><h1>${ escapeText( title ) }</h1><p>${ escapeText( text ) }</p><p><a href="">${ escapeText( retry ) }</a></p></main>`,
		{
			status: 503,
			headers: { 'Content-Type': 'text/html; charset=utf-8' },
		}
	);
}

async function readProgramFile( request ) {
	const cache = await caches.open( CACHE );
	const kept = await cache.match( request );
	if ( kept ) {
		return kept;
	}
	const response = await fetch( request );
	if ( response.ok ) {
		await cache.put( request, response.clone() );
	}
	return response;
}

async function deleteOldFiles() {
	const names = await caches.keys();
	await Promise.all(
		names
			.filter(
				( name ) => name.startsWith( 'pressylo-' ) && name !== CACHE
			)
			.map( ( name ) => caches.delete( name ) )
	);
	await self.clients.claim();
}

// Pages of the Newsroom only, whatever a message says.
const isNewsroomPage = ( url ) => url.startsWith( self.registration.scope );

function showPushMessage( message ) {
	return self.registration.showNotification( message.title, {
		body: message.text,
		tag: message.tag,
		lang: message.language,
		dir: message.direction,
		icon: self.pressylo.icon,
		data: { url: message.url },
	} );
}

async function openPage( url ) {
	const address = isNewsroomPage( url ) ? url : self.registration.scope;
	const windows = await self.clients.matchAll( { type: 'window' } );
	const opened = windows.find( ( client ) => isNewsroomPage( client.url ) );
	if ( opened && 'navigate' in opened ) {
		await opened.focus();
		await opened.navigate( address );
		return;
	}
	await self.clients.openWindow( address );
}

function answerClick( { notification } ) {
	notification.close();
	return openPage( notification.data.url );
}

self.addEventListener( 'install', () => self.skipWaiting() );
self.addEventListener( 'activate', ( event ) =>
	event.waitUntil( deleteOldFiles() )
);
self.addEventListener( 'fetch', ( event ) => {
	if ( isProgramFile( event.request ) ) {
		event.respondWith( readProgramFile( event.request ) );
	} else if ( event.request.mode === 'navigate' ) {
		event.respondWith( fetch( event.request ).catch( createOfflinePage ) );
	}
} );
self.addEventListener( 'push', ( event ) => {
	if ( event.data ) {
		event.waitUntil( showPushMessage( event.data.json() ) );
	}
} );
self.addEventListener( 'notificationclick', ( event ) =>
	event.waitUntil( answerClick( event ) )
);
