/**
 * Asks Google AdSense for one ad of a fixed size. The code of the ad is that of
 * Google, unchanged. Nothing here runs without an account and consent.
 */
window.pressyloAdNetworks = window.pressyloAdNetworks || {};
{
	const ADDRESS =
		'https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js';
	const AGES = { child: '1', teen: '2' };
	let isLoaded = false;

	const load = ( client, options ) => {
		if ( isLoaded ) {
			return;
		}
		isLoaded = true;
		window.adsbygoogle = window.adsbygoogle || [];
		if ( ! options.isPersonal ) {
			window.adsbygoogle.requestNonPersonalizedAds = 1;
		}
		if ( options.hasAutoAds ) {
			window.adsbygoogle.push( {
				google_ad_client: client,
				enable_page_level_ads: true,
			} );
		}
		const script = document.createElement( 'script' );
		script.src = `${ ADDRESS }?client=${ client }`;
		script.async = true;
		script.crossOrigin = 'anonymous';
		document.head.append( script );
	};

	window.pressyloAdNetworks.google_adsense = ( {
		body,
		account,
		unit,
		width,
		height,
		options,
	} ) =>
		new Promise( ( resolve ) => {
			const client = `ca-${ account }`;
			const ad = document.createElement( 'ins' );
			ad.className = 'adsbygoogle';
			ad.style.cssText = `display:inline-block;width:${ width }px;height:${ height }px`;
			ad.dataset.adClient = client;
			ad.dataset.adSlot = unit;
			if ( AGES[ options.age ] ) {
				ad.dataset.tagForAgeTreatment = AGES[ options.age ];
			}
			new window.MutationObserver( ( changes, observer ) => {
				if ( ad.dataset.adStatus ) {
					observer.disconnect();
					resolve( ad.dataset.adStatus === 'filled' );
				}
			} ).observe( ad, { attributeFilter: [ 'data-ad-status' ] } );
			body.append( ad );
			load( client, options );
			window.adsbygoogle.push( {} );
		} );
}
