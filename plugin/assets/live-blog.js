/**
 * Looks for new entries of a live blog while somebody reads it. New ones wait
 * behind a button, so the text never jumps.
 */
( () => {
	const SECONDS = 20;
	const address = window.pressyloLiveBlog;
	// The real one comes after the text of the article.
	const blog = [ ...document.querySelectorAll( '.pressylo-live' ) ].pop();
	if ( ! address || ! blog ) {
		return;
	}
	const list = blog.querySelector( '.pressylo-live__entries' );
	const place = blog.querySelector( '.pressylo-live__new' );
	const heading = blog.querySelector( '.pressylo-live__status' );
	let revision = Number( blog.dataset.revision );
	let newest = null;
	let timer = 0;

	const makeEntry = ( { html } ) => {
		const box = document.createElement( 'template' );
		// Written by our own server, which allows only simple code.
		box.innerHTML = html;
		return box.content.firstElementChild;
	};

	const getShown = () =>
		new Map(
			[ ...list.querySelectorAll( '[data-id]' ) ].map( ( entry ) => [
				Number( entry.dataset.id ),
				entry,
			] )
		);

	/** What was taken out disappears at once. Entries older than the list stay. */
	const remove = () => {
		const ids = new Set( newest.updates.map( ( { id } ) => id ) );
		const oldest = Math.min( ...ids );
		getShown().forEach( ( entry, id ) => {
			if (
				! ids.has( id ) &&
				( id > oldest || newest.count === ids.size )
			) {
				entry.remove();
			}
		} );
	};

	/** Brings the page to what the server says. */
	const show = () => {
		const shown = getShown();
		list.querySelector( '.pressylo-live__empty' )?.remove();
		let before = null;
		newest.updates.forEach( ( update ) => {
			const entry = makeEntry( update );
			const old = shown.get( update.id );
			const isSame = old?.isConnected && old.isEqualNode( entry );
			const current = isSame ? old : entry;
			if ( old && ! isSame ) {
				old.remove();
			}
			if ( before ) {
				before.after( current );
			} else {
				list.prepend( current );
			}
			if ( ! old ) {
				current.classList.add( 'is-new' );
			}
			before = current;
		} );
		place.replaceChildren();
	};

	const offer = ( count ) => {
		const button = document.createElement( 'button' );
		const number = count.toLocaleString(
			document.documentElement.lang || undefined
		);
		button.type = 'button';
		button.textContent =
			count === 1
				? blog.dataset.one
				: blog.dataset.several.replace( '%s', number );
		button.addEventListener( 'click', () => {
			show();
			const first = list.querySelector( '.is-new' );
			first?.setAttribute( 'tabindex', '-1' );
			first?.focus();
		} );
		place.replaceChildren( button );
	};

	const receive = ( answer ) => {
		if ( ! answer.updates || answer.revision === revision ) {
			return;
		}
		revision = answer.revision;
		newest = answer;
		heading.textContent = answer.label;
		heading.classList.toggle( 'is-live', answer.status === 'live' );
		remove();
		const shown = getShown();
		const added = answer.updates.filter( ( { id } ) => ! shown.has( id ) );
		if ( added.length && shown.size ) {
			offer( added.length );
		} else {
			// Only changed or removed entries: they may not wait.
			show();
		}
		if ( answer.status === 'ended' ) {
			stop();
		}
	};

	const look = async () => {
		timer = 0;
		try {
			const answer = await fetch( address, {
				cache: 'no-cache',
				credentials: 'omit',
			} );
			if ( answer.ok ) {
				receive( await answer.json() );
			}
		} catch {
			// Without a connection the next look may succeed.
		}
		if ( ! document.hidden && newest?.status !== 'ended' ) {
			plan( SECONDS );
		}
	};

	// Not all readers ask in the same second.
	function plan( seconds ) {
		clearTimeout( timer );
		timer = setTimeout( look, ( seconds + Math.random() * 3 ) * 1000 );
	}
	function stop() {
		clearTimeout( timer );
		timer = 0;
	}

	document.addEventListener( 'visibilitychange', () => {
		if ( document.hidden ) {
			stop();
		} else if ( newest?.status !== 'ended' ) {
			plan( 0 );
		}
	} );
	plan( 1 );
} )();
