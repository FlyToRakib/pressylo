/**
 * Sends one small message for each page, when the reader leaves or hides it.
 * Without a cookie and without a name. A click on an ad is sent at once.
 */
{
	const settings = window.pressyloVisit;
	const MOST = 25;
	const SECOND = 1000;
	let ads = [];
	let count = 0;

	const mayCount = () =>
		! settings.waits ||
		( typeof window.wp_has_consent === 'function' &&
			window.wp_has_consent( 'statistics' ) );

	const isVisible = () => document.visibilityState === 'visible';

	/** On very busy websites only some pages tell about themselves. */
	const isChosen = Math.random() * settings.every < 1;
	let shownSince = isVisible() ? window.performance.now() : 0;
	let wasSeen = isVisible();
	let isFirst = true;
	let lowest = window.scrollY + window.innerHeight;
	let toldDepth = 0;

	/** How much of the text was on the screen, from 0 to 100. */
	const getDepth = () => {
		const text = document.querySelector( '.entry-content' );
		if ( ! settings.article || ! text ) {
			return 0;
		}
		const { top, height } = text.getBoundingClientRect();
		const part = ( lowest - top - window.scrollY ) / ( height || 1 );
		return Math.round( Math.min( 1, Math.max( 0, part ) ) * 100 );
	};

	const getDevice = () => {
		if ( window.matchMedia( '(min-width: 900px)' ).matches ) {
			return 'desktop';
		}
		return window.matchMedia( '(min-width: 600px)' ).matches
			? 'tablet'
			: 'phone';
	};

	const readSource = () => {
		const { hostname, search } = window.location;
		const values = new URLSearchParams( search );
		const medium = values.get( 'utm_medium' ) ?? '';
		const campaign = values.get( 'utm_campaign' ) ?? '';
		const host = document.referrer
			? new URL( document.referrer ).hostname
			: '';
		return host === hostname
			? { isInside: true }
			: { host, medium, campaign };
	};

	/** What happened on this page since the last message. */
	const describeView = () => {
		const seconds = shownSince
			? Math.round( ( window.performance.now() - shownSince ) / SECOND )
			: 0;
		shownSince = 0;
		if ( ! isChosen || ! wasSeen || ( ! isFirst && ! seconds ) ) {
			return undefined;
		}
		const depth = getDepth();
		const view = {
			article: settings.article,
			first: isFirst,
			seconds,
			depth: depth - toldDepth,
			device: getDevice(),
			...( isFirst && { ...readSource(), term: settings.term } ),
		};
		toldDepth = depth;
		isFirst = false;
		return view;
	};

	const send = ( view ) => {
		if ( ads.length || view ) {
			window.navigator.sendBeacon(
				settings.address,
				JSON.stringify( { ads, view } )
			);
		}
		ads = [];
	};

	const leave = () => {
		if ( mayCount() ) {
			send( describeView() );
		}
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
		if ( ( what === 'click' || ads.length >= MOST ) && mayCount() ) {
			send();
		}
	};

	document.addEventListener( 'visibilitychange', () => {
		if ( isVisible() ) {
			wasSeen = true;
			shownSince = window.performance.now();
		} else {
			leave();
		}
	} );
	window.addEventListener( 'pagehide', leave );
	window.addEventListener(
		'scroll',
		() => {
			lowest = Math.max( lowest, window.scrollY + window.innerHeight );
		},
		{ passive: true }
	);
}
