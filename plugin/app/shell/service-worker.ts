import { checkPushDevice, getStart } from '@pressylo/data';

/** Lets the app open fast, and with a kind page when there is no internet. */
export function registerServiceWorker() {
	const { newsroom_url: url, has_nice_addresses: isNice } = getStart();
	if ( ! isNice || ! ( 'serviceWorker' in navigator ) ) {
		return;
	}
	navigator.serviceWorker
		.register( `${ url }/service-worker`, {
			scope: new URL( url ).pathname,
		} )
		.then( checkPushDevice )
		.catch( () => {
			// The app works without it. Browsers refuse it on "http" addresses.
		} );
}
