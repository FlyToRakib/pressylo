/**
 * Lays two pictures on top of each other. Readers move the border with a slider,
 * so it also works with keys and touch. Without this script both stand side by side.
 */
for ( const block of document.querySelectorAll(
	'.wp-block-pressylo-before-after'
) ) {
	const figures = [ ...block.querySelectorAll( ':scope > figure' ) ];
	const pictures = figures.map( ( figure ) => figure.querySelector( 'img' ) );
	if ( figures.length !== 2 || pictures.includes( null ) ) {
		continue;
	}
	const captions = figures
		.map( ( figure ) => figure.querySelector( 'figcaption' )?.textContent )
		.filter( Boolean );
	const slider = document.createElement( 'input' );
	slider.type = 'range';
	slider.value = '50';
	slider.setAttribute(
		'aria-label',
		pictures.map( ( { alt } ) => alt ).join( ' | ' )
	);
	slider.addEventListener( 'input', () =>
		block.style.setProperty( '--pressylo-border', `${ slider.value }%` )
	);
	const stage = document.createElement( 'div' );
	stage.className = 'pressylo-stage';
	stage.append( ...figures );
	block.classList.add( 'is-ready' );
	block.append( stage, slider );
	if ( captions.length ) {
		const words = document.createElement( 'p' );
		words.className = 'pressylo-both-captions';
		words.textContent = captions.join( ' | ' );
		block.append( words );
	}
}
