/**
 * Shows push messages for readers. It works only for its own small address, so
 * it never touches a page, a cache or the worker of another plugin.
 */
self.addEventListener( 'install', () => self.skipWaiting() );
self.addEventListener( 'activate', ( event ) =>
	event.waitUntil( self.clients.claim() )
);

self.addEventListener( 'push', ( event ) => {
	if ( ! event.data ) {
		return;
	}
	const message = event.data.json();
	event.waitUntil(
		self.registration.showNotification( message.title, {
			body: message.text,
			tag: message.tag,
			renotify: true,
			lang: message.language,
			dir: message.direction,
			icon: message.icon || undefined,
			image: message.image || undefined,
			data: { url: message.url },
		} )
	);
} );

self.addEventListener( 'notificationclick', ( event ) => {
	event.notification.close();
	const { url } = event.notification.data;
	// Only pages of this website, whatever a message says.
	const isOurs = new URL( url ).origin === self.location.origin;
	event.waitUntil( self.clients.openWindow( isOurs ? url : '/' ) );
} );
