const SIZE = 48;

/**
 * The strongest color of a logo, or nothing when it is only black, white and
 * gray.
 *
 * @param url Address of the picture on this website.
 */
export async function findLogoColor( url: string ): Promise< string > {
	const image = new Image();
	image.src = url;
	await image.decode();
	const canvas = document.createElement( 'canvas' );
	canvas.width = SIZE;
	canvas.height = SIZE;
	const context = canvas.getContext( '2d' );
	if ( ! context ) {
		return '';
	}
	context.drawImage( image, 0, 0, SIZE, SIZE );
	const { data } = context.getImageData( 0, 0, SIZE, SIZE );
	// Similar colors together, each with its number of points and their sum.
	const groups = new Map< number, [ number, number, number, number ] >();
	for ( let place = 0; place < data.length; place += 4 ) {
		const [ red = 0, green = 0, blue = 0, visible = 0 ] = data.slice(
			place,
			place + 4
		);
		const spread =
			Math.max( red, green, blue ) - Math.min( red, green, blue );
		if ( visible > 200 && spread > 60 ) {
			const key =
				Math.floor( red / 32 ) * 64 +
				Math.floor( green / 32 ) * 8 +
				Math.floor( blue / 32 );
			const [ count, reds, greens, blues ] = groups.get( key ) ?? [
				0, 0, 0, 0,
			];
			groups.set( key, [
				count + 1,
				reds + red,
				greens + green,
				blues + blue,
			] );
		}
	}
	const [ largest ] = [ ...groups.values() ].sort(
		( a, b ) => b[ 0 ] - a[ 0 ]
	);
	if ( ! largest ) {
		return '';
	}
	const [ count, ...sums ] = largest;
	return `#${ sums
		.map( ( sum ) =>
			Math.round( sum / count )
				.toString( 16 )
				.padStart( 2, '0' )
		)
		.join( '' ) }`;
}
