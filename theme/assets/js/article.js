/**
 * Tools of an article: text size, print, sharing, how far one has read.
 */
{
	const root = document.documentElement;
	const text = document.querySelector( '.pressylo-daily-text' );

	const SIZES = [ '0.9', '1', '1.12', '1.25', '1.4' ];
	let size = '1';
	try {
		const kept = window.localStorage.getItem( 'pressylo-daily-text-size' );
		size = SIZES.includes( kept ) ? kept : '1';
	} catch {
		// The browser keeps nothing.
	}
	const sizeButtons = document.querySelectorAll( '[data-text-size]' );
	const findSize = ( button ) =>
		SIZES[ SIZES.indexOf( size ) + Number( button.dataset.textSize ) ];
	const showSize = () => {
		root.style.setProperty( '--pressylo-daily-text-size', size );
		// Not "disabled", or the keyboard would lose its place.
		for ( const button of sizeButtons ) {
			button.setAttribute(
				'aria-disabled',
				String( ! findSize( button ) )
			);
		}
	};
	showSize();
	for ( const button of sizeButtons ) {
		button.addEventListener( 'click', () => {
			size = findSize( button ) ?? size;
			showSize();
			try {
				window.localStorage.setItem( 'pressylo-daily-text-size', size );
			} catch {
				// The size is then only for this page.
			}
		} );
	}

	document
		.querySelector( '[data-print]' )
		?.addEventListener( 'click', () => window.print() );

	const share = document.querySelector( '[data-share]' );
	if ( share ) {
		const opener = share.querySelector( 'summary' );
		const url = share.dataset.share;
		// Phones and tablets have a window of their own, with the apps of the reader.
		if (
			window.navigator.share &&
			window.matchMedia( '(pointer: coarse)' ).matches
		) {
			opener.addEventListener( 'click', async ( event ) => {
				event.preventDefault();
				try {
					await window.navigator.share( {
						title: document
							.querySelector( 'h1' )
							.textContent.trim(),
						url,
					} );
				} catch ( { name } ) {
					// Closing that window is no error.
					share.open = name !== 'AbortError';
				}
			} );
		}
		document.addEventListener( 'click', ( { target } ) => {
			if ( ! share.contains( target ) ) {
				share.open = false;
			}
		} );
		share.addEventListener( 'focusout', ( { relatedTarget } ) => {
			if ( relatedTarget && ! share.contains( relatedTarget ) ) {
				share.open = false;
			}
		} );
		share.addEventListener( 'keydown', ( { key } ) => {
			if ( key === 'Escape' && share.open ) {
				share.open = false;
				opener.focus();
			}
		} );

		const copy = share.querySelector( '[data-copy]' );
		const words = copy.querySelector( 'span' );
		const before = words.textContent;
		let timer;
		copy.addEventListener( 'click', async () => {
			try {
				await window.navigator.clipboard.writeText( url );
				words.textContent = window.pressyloDaily.words.copied;
				copy.classList.add( 'is-copied' );
				window.clearTimeout( timer );
				timer = window.setTimeout( () => {
					words.textContent = before;
					copy.classList.remove( 'is-copied' );
				}, 2500 );
			} catch {
				// Copying is forbidden here. The address can then be marked by hand.
				words.textContent = url;
			}
		} );
	}

	// On phones the contents list is closed, so the text comes first.
	const contents = document.querySelector( '.pressylo-daily-contents' );
	if ( contents && window.innerWidth < 1200 ) {
		contents.open = false;
	}

	// A link to a comment opens the comments.
	const comments = document.getElementById( 'comments' );
	const openComments = () => {
		if ( /^#(comment|respond)/.test( window.location.hash ) && comments ) {
			comments.open = true;
			document
				.getElementById( window.location.hash.slice( 1 ) )
				?.scrollIntoView();
		}
	};
	openComments();
	window.addEventListener( 'hashchange', openComments );

	const line = document.querySelector( '.pressylo-daily-progress' );
	if ( line && text && text.offsetHeight > 2 * window.innerHeight ) {
		let isWaiting = false;
		const draw = () => {
			isWaiting = false;
			const place = text.getBoundingClientRect();
			const done = ( window.innerHeight - place.top ) / place.height;
			line.style.transform = `scaleX(${ Math.min( 1, Math.max( 0, done ) ) })`;
		};
		window.addEventListener(
			'scroll',
			() => {
				if ( ! isWaiting ) {
					isWaiting = true;
					window.requestAnimationFrame( draw );
				}
			},
			{ passive: true }
		);
	}
}
