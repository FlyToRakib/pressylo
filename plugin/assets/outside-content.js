/**
 * Loads a video or post of another website when the reader wants it. Without
 * this script the link to that website is there.
 */
for ( const box of document.querySelectorAll( '.pressylo-outside-content' ) ) {
	const button = box.querySelector( 'button' );
	const content = box.querySelector( 'template' );
	button.hidden = false;
	button.addEventListener( 'click', () => {
		const loaded = document.importNode( content.content, true );
		const frame = loaded.querySelector( 'iframe' );
		box.replaceWith( loaded );
		if ( frame ) {
			// Who uses keys goes on where the button was.
			frame.focus();
		}
	} );
}
