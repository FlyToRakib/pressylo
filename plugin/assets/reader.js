/**
 * "Save" and "Follow". The page is the same for everybody. Only when a cookie
 * says that somebody is signed in, one request asks what is saved and followed.
 */
{
	const { cookie, marks, actions, failed, article } = window.pressyloReader;
	const all = '[data-pressylo-mark]';
	const isSignedIn = document.cookie
		.split( '; ' )
		.includes( `${ cookie }=1` );
	let state = null;

	const show = ( button, isOn ) => {
		// Beside an icon the words are only for screen readers and the mouse.
		const words = button.querySelector( '.screen-reader-text' ) ?? button;
		button.dataset.off ??= words.textContent;
		words.textContent = isOn ? button.dataset.on : button.dataset.off;
		if ( words !== button ) {
			button.title = words.textContent;
		}
		button.setAttribute( 'role', 'button' );
		button.setAttribute( 'aria-pressed', String( isOn ) );
	};

	const load = async () => {
		const buttons = [ ...document.querySelectorAll( all ) ];
		const url = new URL( marks );
		url.searchParams.set(
			'articles',
			buttons
				.filter( ( { dataset } ) => dataset.pressyloMark === 'save' )
				.map( ( { dataset } ) => dataset.id )
				.join( ',' )
		);
		const response = await window.fetch( url, {
			credentials: 'same-origin',
		} );
		const answer = response.ok ? await response.json() : null;
		if ( ! answer?.nonce ) {
			return null;
		}
		for ( const place of document.querySelectorAll(
			'[data-pressylo-new]'
		) ) {
			place.hidden = ! answer.new_count;
			place.textContent = answer.new_count;
			place.setAttribute( 'role', 'img' );
			place.setAttribute(
				'aria-label',
				`${ place.dataset.pressyloNew } ${ answer.new_count }`
			);
		}
		for ( const button of buttons ) {
			const { pressyloMark: kind, id } = button.dataset;
			const ids = kind === 'save' ? answer.saved : answer.follows[ kind ];
			show( button, ids.includes( Number( id ) ) );
		}
		return answer;
	};

	const change = async ( button, nonce ) => {
		const { pressyloMark: kind, id } = button.dataset;
		const isOn = button.getAttribute( 'aria-pressed' ) !== 'true';
		const names =
			kind === 'save'
				? [ 'save-article', 'unsave-article' ]
				: [ 'follow-item', 'unfollow-item' ];
		const url = new URL( actions );
		const name = names[ isOn ? 0 : 1 ];
		if ( url.searchParams.has( 'rest_route' ) ) {
			url.searchParams.set(
				'rest_route',
				url.searchParams.get( 'rest_route' ) + name
			);
		} else {
			url.pathname += name;
		}
		show( button, isOn );
		try {
			const response = await window.fetch( url, {
				method: 'POST',
				credentials: 'same-origin',
				headers: {
					'Content-Type': 'application/json',
					'X-WP-Nonce': nonce,
				},
				body: JSON.stringify(
					kind === 'save'
						? { article_id: Number( id ) }
						: { type: kind, id: Number( id ) }
				),
			} );
			if ( ! response.ok ) {
				throw new Error( ( await response.json() ).message );
			}
		} catch ( { message } ) {
			show( button, ! isOn );
			window.alert( message || failed ); // eslint-disable-line no-alert
		}
	};

	/**
	 * What somebody has read. It is there only after the reader has asked for
	 * it, and it never leaves the device.
	 */
	const HISTORY = 'pressylo-read-lately';
	const MOST_READ = 50;
	const readHistory = () => {
		try {
			const list = JSON.parse( window.localStorage.getItem( HISTORY ) );
			return Array.isArray( list ) ? list : null;
		} catch {
			return null;
		}
	};
	const writeHistory = ( list ) => {
		try {
			if ( list ) {
				window.localStorage.setItem( HISTORY, JSON.stringify( list ) );
			} else {
				window.localStorage.removeItem( HISTORY );
			}
		} catch {
			// The browser keeps nothing. Then there is no history.
		}
	};
	const showHistory = () => {
		const place = document.querySelector( '[data-pressylo-history-list]' );
		place?.replaceChildren(
			...( readHistory() ?? [] ).map( ( { url, title } ) => {
				const line = document.createElement( 'li' );
				const link = document.createElement( 'a' );
				link.href = url;
				link.textContent = title;
				line.append( link );
				return line;
			} )
		);
	};
	const historySwitch = document.querySelector( '[data-pressylo-history]' );
	if ( historySwitch ) {
		historySwitch.checked = readHistory() !== null;
		showHistory();
		historySwitch.addEventListener( 'change', () => {
			writeHistory( historySwitch.checked ? [] : null );
			showHistory();
		} );
	}
	document
		.querySelector( '[data-pressylo-sign-out]' )
		?.addEventListener( 'click', () => writeHistory( null ) );
	const history = article && isSignedIn ? readHistory() : null;
	if ( history ) {
		writeHistory(
			[
				article,
				...history.filter( ( { url } ) => url !== article.url ),
			].slice( 0, MOST_READ )
		);
	}

	if ( isSignedIn ) {
		state = load().catch( () => null );
	}

	document.addEventListener( 'click', async ( event ) => {
		const button = event.target.closest?.( all );
		if ( ! button ) {
			return;
		}
		event.preventDefault();
		const answer = await state;
		if ( answer ) {
			void change( button, answer.nonce );
			return;
		}
		// Not signed in: the account page leads back to this one.
		const url = new URL( button.href );
		url.searchParams.set( 'return_to', window.location.href );
		window.location.assign( url );
	} );

	document.addEventListener( 'keydown', ( event ) => {
		if ( event.key === ' ' && event.target.matches?.( `${ all }[role]` ) ) {
			event.preventDefault();
			event.target.click();
		}
	} );
}
