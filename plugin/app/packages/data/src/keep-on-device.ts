/**
 * Things that stay in this browser until somebody signs out.
 */
const PREFIX = 'pressylo-kept-';

export const keepOnDevice = {
	/** Does nothing when the browser has no room or forbids it. */
	write( name: string, value: object ) {
		try {
			localStorage.setItem( PREFIX + name, JSON.stringify( value ) );
		} catch {
			// The text is still on the screen.
		}
	},
	read< Value >( name: string ): Value | null {
		try {
			return JSON.parse(
				localStorage.getItem( PREFIX + name ) ?? 'null'
			) as Value | null;
		} catch {
			return null;
		}
	},
	remove( name: string ) {
		try {
			localStorage.removeItem( PREFIX + name );
		} catch {
			// Nothing was kept.
		}
	},
	removeAll() {
		try {
			for ( const name of Object.keys( localStorage ) ) {
				if ( name.startsWith( PREFIX ) ) {
					localStorage.removeItem( name );
				}
			}
		} catch {
			// Nothing was kept.
		}
	},
};
