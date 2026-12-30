/**
 * Lets the browser save something.
 *
 * @param content What.
 * @param name    Name of the file.
 */
export function saveFile( content: Blob, name: string ) {
	const link = document.createElement( 'a' );
	link.href = URL.createObjectURL( content );
	link.download = name;
	link.click();
	// The browser needs a moment before it has read it.
	setTimeout( () => URL.revokeObjectURL( link.href ), 60_000 );
}
