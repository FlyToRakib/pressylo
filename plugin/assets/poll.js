/**
 * Polls. A page can come from a cache, so the numbers are asked for when
 * somebody has voted here before, or when the time is over.
 */
{
	const STORE = 'pressylo-polls';
	const numbers = new Intl.NumberFormat(
		document.documentElement.lang || undefined
	);

	const readVoted = () => {
		try {
			return JSON.parse( window.localStorage.getItem( STORE ) ) ?? [];
		} catch {
			return [];
		}
	};

	const show = ( poll, { vote_count: count, options } ) => {
		const result = poll.querySelector( '.pressylo-poll-result' );
		for ( const { id, percent } of options ) {
			const line = result.querySelector( `[data-option="${ id }"]` );
			if ( line ) {
				line.querySelector( 'strong' ).textContent =
					`${ numbers.format( percent ) }%`;
				line.querySelector( 'progress' ).value = percent;
			}
		}
		result.querySelector( '.pressylo-poll-count' ).textContent =
			numbers.format( count );
		poll.querySelector( 'form' )?.remove();
		result.hidden = false;
		return result;
	};

	const ask = async ( poll ) => {
		const address = new URL( window.pressyloForms.url );
		const route = 'polls/get-poll-result';
		if ( address.searchParams.has( 'rest_route' ) ) {
			address.searchParams.set(
				'rest_route',
				address.searchParams.get( 'rest_route' ) + route
			);
		} else {
			address.pathname += route;
		}
		address.searchParams.set( 'poll_id', poll.dataset.poll );
		const response = await window.fetch( address );
		if ( response.ok ) {
			show( poll, await response.json() );
		}
	};

	for ( const poll of document.querySelectorAll( '.pressylo-poll' ) ) {
		const { poll: id, ends } = poll.dataset;
		if ( ! poll.querySelector( 'form' ) ) {
			continue;
		}
		if (
			readVoted().includes( id ) ||
			( ends && Date.parse( ends ) < Date.now() )
		) {
			ask( poll ).catch( () => {} );
		}
		poll.addEventListener( 'pressylo-sent', ( { detail } ) => {
			window.localStorage.setItem(
				STORE,
				JSON.stringify( [ ...readVoted(), id ].slice( -100 ) )
			);
			show( poll, detail ).focus();
		} );
	}
}
