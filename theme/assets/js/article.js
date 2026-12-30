/**
 * Tools of an article: text size, copying the address, how far one has read.
 */
{
	const root = document.documentElement;
	const text = document.querySelector( '.pressylo-daily-text' );

	const SIZES = [ '1', '1.12', '1.25' ];
	const setSize = ( size ) =>
		root.style.setProperty( '--pressylo-daily-text-size', size );
	let size = '1';
	try {
		const kept = window.localStorage.getItem( 'pressylo-daily-text-size' );
		size = SIZES.includes( kept ) ? kept : '1';
	} catch {
		// The browser keeps nothing.
	}
	if ( size !== '1' ) {
		setSize( size );
	}
	document
		.querySelector( '[data-text-size]' )
		?.addEventListener( 'click', () => {
			size = SIZES[ ( SIZES.indexOf( size ) + 1 ) % SIZES.length ];
			setSize( size );
			try {
				window.localStorage.setItem( 'pressylo-daily-text-size', size );
			} catch {
				// The size is then only for this page.
			}
		} );

	const copy = document.querySelector( '[data-copy]' );
	copy?.addEventListener( 'click', async () => {
		try {
			await window.navigator.clipboard.writeText( copy.dataset.copy );
			copy.textContent = window.pressyloDaily.words.copied;
		} catch {
			// Copying is forbidden here. The address can then be marked by hand.
			copy.textContent = copy.dataset.copy;
		}
	} );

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
