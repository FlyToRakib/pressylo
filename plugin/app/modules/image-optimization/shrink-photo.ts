/**
 * Makes a photo of a camera smaller before it is sent. The website never shows
 * more, so the upload is faster and the server has less to do and to keep.
 */

/** WordPress makes larger photos smaller to the same length. */
const MOST_PIXELS = 2560;

/** High, because the server cuts all sizes from this file. */
const QUALITY = 0.9;

/** All facts about a photo stand before the picture itself. */
const HEAD_BYTES = 1024 * 1024;

const APP1 = 0xe1;
const APP13 = 0xed;
const EXIF = 'Exif\0\0';
/** Who made it, whose rights, which words: these parts are kept. */
const KEPT: Array< [ number, string ] > = [
	[ APP1, EXIF ],
	[ APP1, 'http://ns.adobe.com/xap/1.0/\0' ],
	[ APP13, 'Photoshop 3.0\0' ],
];

interface JpegHead {
	width: number;
	height: number;
	/** Facts about the photo, ready for another file. */
	facts: Uint8Array< ArrayBuffer >[];
}

const startsWith = ( bytes: Uint8Array, text: string ) =>
	Array.from( text ).every(
		( letter, place ) => bytes[ place ] === letter.charCodeAt( 0 )
	);

/**
 * Says that the photo stands upright, because the browser has turned it.
 *
 * @param part The part with the facts of the camera. It is changed.
 */
function setUpright( part: Uint8Array< ArrayBuffer > ) {
	// Marker, length and "Exif" stand before the tables.
	const tables = new DataView( part.buffer, part.byteOffset + 10 );
	const isLittle = tables.getUint16( 0 ) === 0x4949;
	const first = tables.getUint32( 4, isLittle );
	const count = tables.getUint16( first, isLittle );
	for ( let index = 0; index < count; index++ ) {
		const entry = first + 2 + index * 12;
		if ( tables.getUint16( entry, isLittle ) === 0x0112 ) {
			tables.setUint16( entry + 8, 1, isLittle );
		}
	}
}

/**
 * Reads size and facts of a JPEG.
 *
 * @param bytes The beginning of the file.
 * @return Null when it cannot be understood.
 */
function readHead( bytes: Uint8Array< ArrayBuffer > ): JpegHead | null {
	const view = new DataView( bytes.buffer );
	const facts: JpegHead[ 'facts' ] = [];
	let place = 2;
	while ( place + 9 < bytes.length && bytes[ place ] === 0xff ) {
		const marker = bytes[ place + 1 ] as number;
		const end = place + 2 + view.getUint16( place + 2 );
		// The start of the picture says how large it is.
		if (
			marker >= 0xc0 &&
			marker <= 0xcf &&
			! [ 0xc4, 0xc8, 0xcc ].includes( marker )
		) {
			return {
				height: view.getUint16( place + 5 ),
				width: view.getUint16( place + 7 ),
				facts,
			};
		}
		const content = bytes.subarray( place + 4, end );
		const kept = KEPT.find(
			( [ kind, name ] ) => kind === marker && startsWith( content, name )
		);
		if ( kept ) {
			const part = bytes.slice( place, end );
			if ( kept[ 1 ] === EXIF ) {
				setUpright( part );
			}
			facts.push( part );
		}
		place = end;
	}
	return null;
}

/**
 * Draws the photo smaller.
 *
 * @param file   The photo.
 * @param width  New width.
 * @param height New height.
 */
async function draw( file: File, width: number, height: number ) {
	const photo = await createImageBitmap( file, {
		imageOrientation: 'from-image',
	} );
	// A photo that was held upright comes out with its sides changed.
	const isTurned = photo.width > photo.height !== width > height;
	const canvas = document.createElement( 'canvas' );
	canvas.width = isTurned ? height : width;
	canvas.height = isTurned ? width : height;
	const context = canvas.getContext( '2d' );
	if ( context ) {
		context.imageSmoothingQuality = 'high';
		context.drawImage( photo, 0, 0, canvas.width, canvas.height );
	}
	photo.close();
	return new Promise< Blob | null >( ( resolve ) =>
		context
			? canvas.toBlob( resolve, 'image/jpeg', QUALITY )
			: resolve( null )
	);
}

/**
 * Makes a large JPEG smaller. Everything else stays as it is, and so does a
 * photo that this browser cannot change: the server takes it, too.
 *
 * @param file What the person has chosen.
 */
export async function shrinkPhoto( file: File ): Promise< File > {
	if ( file.type !== 'image/jpeg' ) {
		return file;
	}
	try {
		const head = readHead(
			new Uint8Array( await file.slice( 0, HEAD_BYTES ).arrayBuffer() )
		);
		const longest = head ? Math.max( head.width, head.height ) : 0;
		if ( ! head || longest <= MOST_PIXELS ) {
			return file;
		}
		const scale = MOST_PIXELS / longest;
		const small = await draw(
			file,
			Math.max( 1, Math.round( head.width * scale ) ),
			Math.max( 1, Math.round( head.height * scale ) )
		);
		if ( small?.type !== 'image/jpeg' || small.size >= file.size ) {
			return file;
		}
		return new File(
			// The facts stand directly after the two bytes that begin a JPEG.
			[ small.slice( 0, 2 ), ...head.facts, small.slice( 2 ) ],
			file.name,
			{ type: file.type, lastModified: file.lastModified }
		);
	} catch {
		return file;
	}
}
