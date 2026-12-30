/**
 * Opens the pages of the e-paper in a window, where readers turn pages and
 * make them larger. Without this file a page opens as a picture.
 */
{
	const links = [ ...document.querySelectorAll( '[data-epaper] a' ) ];
	const { closeWindow, nextPage, previousPage, zoomPage } =
		window.pressyloDaily.words;
	const viewer = document.createElement( 'dialog' );
	viewer.className = 'pressylo-daily-viewer';
	const title = document.createElement( 'p' );
	title.id = 'pressylo-daily-viewer-title';
	title.setAttribute( 'aria-live', 'polite' );
	viewer.setAttribute( 'aria-labelledby', title.id );
	const area = document.createElement( 'div' );
	area.className = 'pressylo-daily-viewer__page';
	area.tabIndex = 0;
	area.setAttribute( 'role', 'group' );
	area.setAttribute( 'aria-labelledby', title.id );
	const picture = document.createElement( 'img' );
	picture.alt = '';
	let place = 0;

	const setZoom = ( isLarge ) => {
		viewer.classList.toggle( 'is-large', isLarge );
		zoom.setAttribute( 'aria-pressed', String( isLarge ) );
	};
	const show = ( number ) => {
		place = Math.min( links.length - 1, Math.max( 0, number ) );
		picture.src = links[ place ].href;
		area.replaceChildren( picture );
		title.textContent = links[ place ].textContent.trim();
		previous.disabled = place === 0;
		next.disabled = place === links.length - 1;
		area.scrollTo( 0, 0 );
	};
	const addButton = ( label, sign, onPress ) => {
		const button = document.createElement( 'button' );
		button.type = 'button';
		button.className = 'pressylo-daily-button pressylo-daily-button--quiet';
		button.setAttribute( 'aria-label', label );
		button.title = label;
		button.textContent = sign;
		button.addEventListener( 'click', onPress );
		return button;
	};
	const previous = addButton( previousPage, '‹', () => show( place - 1 ) );
	const next = addButton( nextPage, '›', () => show( place + 1 ) );
	const zoom = addButton( zoomPage, '+', () =>
		setZoom( ! viewer.classList.contains( 'is-large' ) )
	);
	const close = addButton( closeWindow, '×', () => viewer.close() );
	const bar = document.createElement( 'div' );
	bar.className = 'pressylo-daily-viewer__bar';
	bar.append( title, previous, next, zoom, close );
	viewer.append( bar, area );
	document.body.append( viewer );

	links.forEach( ( link, number ) =>
		link.addEventListener( 'click', ( event ) => {
			// A new tab is still possible.
			if ( event.ctrlKey || event.metaKey || event.shiftKey ) {
				return;
			}
			event.preventDefault();
			setZoom( false );
			show( number );
			viewer.showModal();
		} )
	);
	viewer.addEventListener( 'keydown', ( { key } ) => {
		const step = { ArrowLeft: -1, ArrowRight: 1 }[ key ];
		if ( step && ! viewer.classList.contains( 'is-large' ) ) {
			show( place + step );
		}
	} );
	viewer.addEventListener( 'close', () => links[ place ].focus() );
}
