import { useNavigate, useSearch } from '@tanstack/react-router';

/** What is chosen, as it stands in the address. */
export function useListState() {
	const search = useSearch( { strict: false } ) as Record< string, unknown >;
	const navigate = useNavigate();
	const state = Object.fromEntries(
		Object.entries( search ).map( ( [ name, value ] ) => [
			name,
			String( value ),
		] )
	);
	const change = ( changes: Record< string, string > ) =>
		void navigate( {
			to: '.',
			replace: true,
			search: ( ( old: Record< string, unknown > ) =>
				Object.fromEntries(
					Object.entries( { ...old, ...changes } ).filter(
						( [ , value ] ) => value !== ''
					)
				) ) as never,
		} );
	return { state, change };
}

/**
 * Properties of a link to a page that the server has named.
 *
 * @param path E.g. "people?role=editor".
 */
export function getLinkTo( path: string ) {
	const [ page = '', query = '' ] = path.split( '?' );
	return {
		to: `/${ page }`,
		search: Object.fromEntries( new URLSearchParams( query ) ) as never,
	};
}
