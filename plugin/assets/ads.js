/**
 * Chooses the ads of a page. The server prints which ones are possible, so the
 * page itself can be kept in a cache. An ad is loaded once, shortly before the
 * reader sees it, and never changed.
 */
{
	const settings = window.pressyloAds;
	const STORE = 'pressylo-ads';
	const MINUTE = 60000;
	const NETWORK_WAIT = 5000;
	const LARGE = 242000;

	/** Advertisers and their kinds that are on this page already. */
	const shown = { advertisers: new Set(), categories: new Set() };

	const getDevice = () => {
		if ( window.matchMedia( '(min-width: 900px)' ).matches ) {
			return 'desktop';
		}
		return window.matchMedia( '(min-width: 600px)' ).matches
			? 'tablet'
			: 'phone';
	};
	const device = getDevice();

	/** Whether the reader agreed to ads that remember something. */
	const hasConsent = () => {
		if ( typeof window.wp_has_consent === 'function' ) {
			return window.wp_has_consent( 'marketing' );
		}
		return ! settings.waits;
	};

	/** Campaigns that were stopped after this page was made. */
	const loadStops = async () => {
		if ( ! settings.stops ) {
			return [];
		}
		try {
			const minute = Math.floor( Date.now() / MINUTE );
			const answer = await fetch( `${ settings.stops }?m=${ minute }`, {
				signal: window.AbortSignal.timeout( 2000 ),
			} );
			return answer.ok ? await answer.json() : [];
		} catch {
			// The dates in the page still count.
			return [];
		}
	};
	const stops = loadStops();

	/** How often this reader saw each campaign today. Only on this device. */
	const readViews = () => {
		const today = new Date().toDateString();
		try {
			const saved = JSON.parse( window.localStorage.getItem( STORE ) );
			return saved?.day === today ? saved : { day: today, views: {} };
		} catch {
			return { day: today, views: {} };
		}
	};
	const rememberView = ( ad ) => {
		if ( ! ad.most || ! hasConsent() ) {
			return;
		}
		const saved = readViews();
		saved.views[ ad.campaign ] = ( saved.views[ ad.campaign ] ?? 0 ) + 1;
		try {
			window.localStorage.setItem( STORE, JSON.stringify( saved ) );
		} catch {
			// The browser keeps nothing. Then there is no limit.
		}
	};

	const getSize = ( ad ) => {
		const text = ( device === 'phone' && ad.phoneSize ) || ad.size;
		const [ width, height ] = ( text ?? '' ).split( 'x' ).map( Number );
		return { width: width || 0, height: height || 0 };
	};

	const isPossible = ( ad, place, stopped ) => {
		const now = Date.now() / 1000;
		// Days and hours are those of the newspaper, not of the reader.
		const clock = new Date( Date.now() + settings.offset * MINUTE );
		const views = ad.most && hasConsent() ? readViews().views : {};
		return (
			ad.devices.includes( device ) &&
			( ad.from ?? 0 ) <= now &&
			( ! ad.until || ad.until > now ) &&
			! stopped.includes( ad.campaign ) &&
			( ! ad.days || ad.days.includes( clock.getUTCDay() ) ) &&
			( ! ad.hours || ad.hours.includes( clock.getUTCHours() ) ) &&
			( ! ad.most || ( views[ ad.campaign ] ?? 0 ) < ad.most ) &&
			getSize( ad ).width <= place.clientWidth &&
			( ! ad.category ||
				shown.advertisers.has( ad.advertiser ) ||
				! shown.categories.has( ad.category ) )
		);
	};

	/**
	 * One of the highest tier. A larger weight is taken more often.
	 *
	 * @param {Object[]} ads Possible ones.
	 * @return {Object|undefined} The ad.
	 */
	const draw = ( ads ) => {
		const tier = Math.min( ...ads.map( ( ad ) => ad.tier ?? 0 ) );
		const best = ads.filter( ( ad ) => ( ad.tier ?? 0 ) === tier );
		let rest =
			Math.random() * best.reduce( ( sum, ad ) => sum + ad.weight, 0 );
		return best.find( ( ad ) => ( rest -= ad.weight ) < 0 ) ?? best[ 0 ];
	};

	const make = ( name, part, content ) => {
		const element = document.createElement( name );
		element.className = `pressylo-ad-${ part }`;
		if ( content ) {
			element.textContent = content;
		}
		return element;
	};

	const makePicture = ( ad ) => {
		const { width, height } = getSize( ad );
		const picture = make( 'img', 'picture' );
		picture.src =
			( device === 'phone' && ad.phoneSize && ad.phoneImage ) || ad.image;
		picture.alt = ad.alt ?? '';
		picture.decoding = 'async';
		if ( width ) {
			picture.width = width;
			picture.height = height;
		}
		return picture;
	};

	const makeLink = ( ad, place ) => {
		const link = make( 'a', 'link' );
		if ( /^https?:\/\//i.test( ad.url ) ) {
			link.href = ad.url;
		}
		link.target = '_blank';
		link.rel = 'sponsored noopener';
		link.addEventListener( 'click', () => count( 'click', ad, place ) );
		return link;
	};

	/** What stands inside, by kind of ad. */
	const BUILDERS = {
		image: ( ad, place ) => {
			const link = makeLink( ad, place );
			link.append( makePicture( ad ) );
			return [ link ];
		},
		text: ( ad, place ) => {
			const link = makeLink( ad, place );
			link.append( make( 'strong', 'headline', ad.headline ) );
			if ( ad.text ) {
				link.append( make( 'span', 'text', ad.text ) );
			}
			return [ link ];
		},
		native: ( ad, place ) => {
			const [ link ] = BUILDERS.text( ad, place );
			link.prepend( makePicture( ad ) );
			return [ link ];
		},
		video: ( ad, place ) => {
			const video = make( 'video', 'video' );
			video.src = ad.video;
			video.controls = true;
			video.muted = true;
			video.playsInline = true;
			video.preload = 'metadata';
			const link = makeLink( ad, place );
			link.textContent = ad.headline || new URL( ad.url ).hostname;
			return [ video, link ];
		},
	};

	/**
	 * Tells the counting of visits, if the owner switched it on.
	 *
	 * @param {string}  what  "loaded", "viewable" or "click".
	 * @param {Object}  ad    The ad.
	 * @param {Element} place Where it stands.
	 */
	const count = ( what, ad, place ) => {
		if ( ! settings.isStaff ) {
			window.pressyloVisit?.addAd(
				what,
				ad.id,
				place.dataset.slot,
				device
			);
		}
	};

	/**
	 * Seen means: half of it for one second without a break. For a very large ad
	 * 30 percent are enough.
	 *
	 * @param {Object}  ad    The ad.
	 * @param {Element} place Where it stands.
	 */
	const watch = ( ad, place ) => {
		const { width, height } = getSize( ad );
		const part = width * height > LARGE ? 0.3 : 0.5;
		let timer = 0;
		const observer = new window.IntersectionObserver(
			( [ entry ] ) => {
				clearTimeout( timer );
				if ( entry.intersectionRatio < part ) {
					return;
				}
				timer = setTimeout( () => {
					if ( document.visibilityState === 'visible' ) {
						observer.disconnect();
						rememberView( ad );
						count( 'viewable', ad, place );
					}
				}, 1000 );
			},
			{ threshold: [ 0, part ] }
		);
		observer.observe( place.querySelector( '.pressylo-ad-body' ) );
	};

	const loadScript = ( address ) =>
		new Promise( ( resolve, reject ) => {
			const script = document.createElement( 'script' );
			script.src = address;
			script.async = true;
			script.onload = resolve;
			script.onerror = reject;
			document.head.append( script );
		} );

	/** Scripts of ad networks. Each one is loaded once. */
	const connectors = {};
	const askNetwork = async ( ad, body ) => {
		const network = settings.networks[ ad.network ];
		if ( ! network || ! hasConsent() ) {
			return false;
		}
		connectors[ ad.network ] ??= loadScript( network.script );
		const wait = new Promise( ( resolve ) =>
			setTimeout( () => resolve( false ), NETWORK_WAIT )
		);
		try {
			await connectors[ ad.network ];
			return await Promise.race( [
				wait,
				window.pressyloAdNetworks[ ad.network ]( {
					body,
					account: network.account,
					unit: ad.unit,
					...getSize( ad ),
					options: settings.options,
				} ),
			] );
		} catch {
			// Stopped by the browser of the reader. We respect that.
			return false;
		}
	};

	/**
	 * Colleagues never see an ad of a network, so they cannot click on it.
	 *
	 * @param {string} words  Name of the place.
	 * @param {number} height In pixels.
	 */
	const makeBox = ( words, height ) => {
		const box = make( 'div', 'box', words );
		box.style.blockSize = `${ height }px`;
		return box;
	};

	const addClose = ( place ) => {
		const button = make( 'button', 'close' );
		button.type = 'button';
		button.setAttribute( 'aria-label', settings.close );
		button.textContent = '×';
		button.addEventListener( 'click', () => place.remove() );
		place.append( button );
	};

	/**
	 * Nothing to show. Below the view the place closes. Above it stays, so the
	 * text does not jump.
	 *
	 * @param {Element} place The place.
	 */
	const leaveEmpty = ( place ) => {
		place.replaceChildren();
		if ( place.getBoundingClientRect().top >= window.innerHeight ) {
			place.hidden = true;
		}
	};

	/**
	 * Room was kept for the largest possible ad. Below the view a smaller one
	 * gives back what it does not need. In view it stays, so nothing jumps.
	 *
	 * @param {Object}  ad    The ad.
	 * @param {Element} place The place.
	 */
	const fitHeight = ( ad, place ) => {
		// The height of the others is not known before they are loaded.
		if (
			( ad.type === 'text' ||
				( ad.type === 'image' && getSize( ad ).height ) ) &&
			place.getBoundingClientRect().top >= window.innerHeight
		) {
			place.style.minHeight = '0';
		}
	};

	const show = async ( place ) => {
		let ads = JSON.parse( place.dataset.ads );
		const stopped = await stops;
		if ( ! ads.length && settings.isStaff ) {
			const height = window
				.getComputedStyle( place )
				.getPropertyValue( `--pressylo-ad-${ device }` );
			place.append( makeBox( place.dataset.name, parseInt( height ) ) );
			return;
		}
		for (;;) {
			ads = ads.filter( ( ad ) => isPossible( ad, place, stopped ) );
			const ad = draw( ads );
			if ( ! ad ) {
				leaveEmpty( place );
				return;
			}
			const isSponsor = place.dataset.slot === 'sponsor_line';
			const label = make(
				'span',
				'label',
				isSponsor ? settings.presentedBy : settings.label
			);
			const body = make( 'div', 'body' );
			body.dataset.type = ad.type;
			if ( ad.type !== 'network' ) {
				body.append( ...BUILDERS[ ad.type ]( ad, place ) );
				place.replaceChildren( label, body );
			} else if ( settings.isStaff ) {
				body.append(
					makeBox(
						`${ place.dataset.name } ${ ad.size }`,
						getSize( ad ).height
					)
				);
				place.replaceChildren( label, body );
			} else {
				place.replaceChildren( body );
				if ( ! ( await askNetwork( ad, body ) ) ) {
					// The next one in the order.
					ads = ads.filter( ( other ) => other !== ad );
					continue;
				}
				place.prepend( label );
			}
			if ( ad.paidBy ) {
				place.append(
					make(
						'span',
						'payer',
						settings.paidBy.replace( '%s', ad.paidBy )
					)
				);
			}
			if ( ad.advertiser ) {
				shown.advertisers.add( ad.advertiser );
				shown.categories.add( ad.category );
			}
			if ( place.dataset.slot === 'phone_sticky' ) {
				addClose( place );
			}
			fitHeight( ad, place );
			place.classList.add( 'is-filled' );
			count( 'loaded', ad, place );
			watch( ad, place );
			return;
		}
	};

	const near = new window.IntersectionObserver(
		( entries ) => {
			for ( const { isIntersecting, target } of entries ) {
				if ( isIntersecting ) {
					near.unobserve( target );
					show( target );
				}
			}
		},
		{ rootMargin: '400px 0px' }
	);

	/**
	 * Places on another kind of device are hidden, and nothing is asked for them.
	 *
	 * @param {Document|Element} root Where to look.
	 */
	const start = ( root ) => {
		for ( const place of root.querySelectorAll( '.pressylo-ad' ) ) {
			if (
				! place.dataset.started &&
				window.getComputedStyle( place ).display !== 'none'
			) {
				place.dataset.started = 'yes';
				near.observe( place );
			}
		}
	};
	start( document );
	// "Load more" brings new articles, and new places with them.
	document.addEventListener( 'pressylo-content-added', ( event ) =>
		start( event.target )
	);
}
