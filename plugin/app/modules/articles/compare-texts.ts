/**
 * Finds out which words are new and which are gone.
 */
export interface Piece {
	text: string;
	kind: 'same' | 'gone' | 'new';
}

/** With more words than this only whole paragraphs are compared. */
const MOST_PAIRS = 4_000_000;

/** Text without code. Each paragraph stands on its own. */
export function readPlainText( html: string ) {
	const page = new DOMParser().parseFromString(
		html.replace(
			/<\/(p|h[1-6]|li|blockquote|figcaption|tr)>|<br\s*\/?>/gi,
			'\n\n$&'
		),
		'text/html'
	);
	return ( page.body.textContent ?? '' )
		.replace( /[ \t]+/g, ' ' )
		.replace( /\s*\n\s*/g, '\n\n' )
		.trim();
}

const join = ( pieces: Piece[] ) =>
	pieces.reduce< Piece[] >( ( all, piece ) => {
		const last = all.at( -1 );
		if ( last?.kind === piece.kind ) {
			last.text += piece.text;
		} else if ( piece.text ) {
			all.push( { ...piece } );
		}
		return all;
	}, [] );

/**
 * The longest row of parts that both have, and what lies between them.
 *
 * @param before Parts of the old text.
 * @param after  Parts of the new text.
 */
function compareParts( before: string[], after: string[] ): Piece[] {
	const width = after.length + 1;
	const lengths = new Uint32Array( ( before.length + 1 ) * width );
	for ( let one = before.length - 1; one >= 0; one-- ) {
		for ( let two = after.length - 1; two >= 0; two-- ) {
			lengths[ one * width + two ] =
				before[ one ] === after[ two ]
					? lengths[ ( one + 1 ) * width + two + 1 ]! + 1
					: Math.max(
							lengths[ ( one + 1 ) * width + two ]!,
							lengths[ one * width + two + 1 ]!
						);
		}
	}
	const pieces: Piece[] = [];
	let [ one, two ] = [ 0, 0 ];
	while ( one < before.length && two < after.length ) {
		if ( before[ one ] === after[ two ] ) {
			pieces.push( { text: before[ one ]!, kind: 'same' } );
			one++;
			two++;
		} else if (
			lengths[ ( one + 1 ) * width + two ]! >=
			lengths[ one * width + two + 1 ]!
		) {
			pieces.push( { text: before[ one++ ]!, kind: 'gone' } );
		} else {
			pieces.push( { text: after[ two++ ]!, kind: 'new' } );
		}
	}
	return [
		...pieces,
		...before
			.slice( one )
			.map( ( text ): Piece => ( { text, kind: 'gone' } ) ),
		...after
			.slice( two )
			.map( ( text ): Piece => ( { text, kind: 'new' } ) ),
	];
}

export function compareTexts( before: string, after: string ): Piece[] {
	// What is the same at both ends needs no work.
	const [ old, now ] = [ before, after ].map( ( text ) =>
		text.split( /(\s+)/ ).filter( Boolean )
	) as [ string[], string[] ];
	let start = 0;
	while ( start < old.length && old[ start ] === now[ start ] ) {
		start++;
	}
	let end = 0;
	while (
		end < Math.min( old.length, now.length ) - start &&
		old[ old.length - 1 - end ] === now[ now.length - 1 - end ]
	) {
		end++;
	}
	const cut = ( parts: string[] ) => parts.slice( start, parts.length - end );
	const [ oldPart, newPart ] = [ cut( old ), cut( now ) ];
	const middle =
		oldPart.length * newPart.length > MOST_PAIRS
			? compareParts(
					oldPart.join( '' ).split( /(?<=\n\n)/ ),
					newPart.join( '' ).split( /(?<=\n\n)/ )
				)
			: compareParts( oldPart, newPart );
	return join( [
		{ text: old.slice( 0, start ).join( '' ), kind: 'same' },
		...middle,
		{ text: old.slice( old.length - end ).join( '' ), kind: 'same' },
	] );
}
