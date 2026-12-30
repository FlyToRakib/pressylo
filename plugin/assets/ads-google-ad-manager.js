/**
 * Asks Google Ad Manager for one ad of a fixed size. Nothing here runs without
 * an account and consent.
 */
window.pressyloAdNetworks = window.pressyloAdNetworks || {};
{
	const ADDRESS = 'https://securepubads.g.doubleclick.net/tag/js/gpt.js';
	let isLoaded = false;
	let number = 0;

	const load = ( options ) => {
		if ( isLoaded ) {
			return;
		}
		isLoaded = true;
		window.googletag = window.googletag || { cmd: [] };
		window.googletag.cmd.push( () => {
			window.googletag.pubads().setPrivacySettings( {
				nonPersonalizedAds: ! options.isPersonal,
				childDirectedTreatment: options.age === 'child' ? true : null,
				underAgeOfConsent: options.age === 'teen' ? true : null,
			} );
			window.googletag.enableServices();
		} );
		const script = document.createElement( 'script' );
		script.src = ADDRESS;
		script.async = true;
		script.crossOrigin = 'anonymous';
		document.head.append( script );
	};

	window.pressyloAdNetworks.google_ad_manager = ( {
		body,
		account,
		unit,
		width,
		height,
		options,
	} ) =>
		new Promise( ( resolve ) => {
			load( options );
			const box = document.createElement( 'div' );
			box.id = `pressylo-gam-${ ++number }`;
			box.style.cssText = `width:${ width }px;height:${ height }px`;
			body.append( box );
			window.googletag.cmd.push( () => {
				const { googletag } = window;
				const slot = googletag.defineSlot(
					`/${ account }/${ unit }`,
					[ width, height ],
					box.id
				);
				if ( ! slot ) {
					resolve( false );
					return;
				}
				googletag
					.pubads()
					.addEventListener( 'slotRenderEnded', ( event ) => {
						if ( event.slot === slot ) {
							resolve( ! event.isEmpty );
						}
					} );
				slot.addService( googletag.pubads() );
				googletag.display( box.id );
			} );
		} );
}
