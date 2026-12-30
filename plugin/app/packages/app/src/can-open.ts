/**
 * Whether a menu entry or a command leads this person anywhere.
 */
import { can } from '@pressylo/data';
import { routes } from './registry';

/** Compares piece by piece. "$id" stands for any piece. */
function isPathOf( path: string, address: string ) {
	const [ wanted, given ] = [ path.split( '/' ), address.split( '/' ) ];
	return (
		wanted.length === given.length &&
		wanted.every(
			( piece, place ) =>
				piece.startsWith( '$' ) || piece === given[ place ]
		)
	);
}

/**
 * The entry has its own permission, and so has the page behind it. Without both
 * the person would only read "You have no access to this page".
 *
 * @param entry            Entry of the menu or command.
 * @param entry.to         Where it leads, e.g. "/settings/email".
 * @param entry.permission What the entry itself asks for.
 */
export function canOpen( {
	to,
	permission,
}: {
	to: string;
	permission?: string;
} ) {
	if ( permission && ! can( permission ) ) {
		return false;
	}
	const address = to.replace( /[?#].*$/, '' ).replace( /^\//, '' );
	const all = routes.getAll();
	const page =
		all.find( ( { path } ) => path === address ) ??
		all.find( ( { path } ) => isPathOf( path, address ) );
	return ! page?.permission || can( page.permission );
}
