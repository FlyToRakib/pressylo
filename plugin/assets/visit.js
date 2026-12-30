/**
 * Sends one small message for each page, when the reader leaves or hides it.
 * Without a cookie and without a name. A click is sent at once.
 */
{
	const settings = window.pressyloVisit;
	const MOST = 25;
	let ads = [];
	let count = 0;

	const mayCount = () =>
		! settings.waits ||
		( typeof window.wp_has_consent === 'function' &&
			window.wp_has_consent( 'statistics' ) );

	const send = () => {
		if ( ads.length && mayCount() ) {
			window.navigator.sendBeacon(
				settings.address,
				JSON.stringify( { ads } )
			);
		}
		ads = [];
	};

	/**
	 * @param {string} what   "loaded", "viewable" or "click".
	 * @param {number} id     The ad.
	 * @param {string} slot   Where it stands.
	 * @param {string} device "phone", "tablet" or "desktop".
	 */
	settings.addAd = ( what, id, slot, device ) => {
		if ( ++count > MOST * 3 ) {
			return;
		}
		ads.push( { id, slot, device, what } );
		if ( what === 'click' || ads.length >= MOST ) {
			send();
		}
	};

	document.addEventListener( 'visibilitychange', () => {
		if ( document.visibilityState === 'hidden' ) {
			send();
		}
	} );
	window.addEventListener( 'pagehide', send );
}
