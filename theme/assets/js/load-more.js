/**
 * Turns "Older" into a button that adds the next page below. The address
 * changes too, so Back leads to the same place. Without this file there are
 * numbered pages.
 */
{
	const list = document.querySelector( '[data-list]' );
	const next = document.querySelector( '.pagination a.next' );
	if ( list && next ) {
		const { loadMore, loading } = window.pressyloDaily.words;
		const button = document.createElement( 'button' );
		button.type = 'button';
		button.className =
			'pressylo-daily-button pressylo-daily-button--quiet pressylo-daily-load-more';
		button.textContent = loadMore;
		let address = next.href;
		button.addEventListener( 'click', async () => {
			button.disabled = true;
			button.textContent = loading;
			try {
				const answer = await fetch( address );
				if ( ! answer.ok ) {
					throw new Error( String( answer.status ) );
				}
				const page = new window.DOMParser().parseFromString(
					await answer.text(),
					'text/html'
				);
				const added = [
					...page.querySelector( '[data-list]' ).children,
				];
				list.append( ...added );
				// The second one is for the ads of the plugin.
				for ( const name of [
					'pressylo-daily-list-added',
					'pressylo-content-added',
				] ) {
					list.dispatchEvent(
						new window.CustomEvent( name, { bubbles: true } )
					);
				}
				added[ 0 ]?.querySelector( 'a' )?.focus();
				window.history.replaceState( null, '', address );
				document
					.querySelector( '.pagination' )
					.replaceWith( page.querySelector( '.pagination' ) );
				const following = page.querySelector( 'a.next' );
				const link =
					following ?? document.querySelector( '.pagination a.next' );
				address = link?.href;
				button.hidden = ! address;
				button.disabled = false;
				button.textContent = loadMore;
			} catch {
				// Then as without this file.
				window.location.assign( address );
			}
		} );
		document.querySelector( '.pagination' ).before( button );
	}
}
