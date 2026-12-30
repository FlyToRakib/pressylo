/**
 * Actions inside screens: reading with a memory, and changing.
 */
import {
	keepPreviousData,
	QueryClient,
	useInfiniteQuery,
	useMutation,
	useQuery,
	useQueryClient,
} from '@tanstack/react-query';
import { ActionError } from './action-error';
import {
	type ActionInput,
	type ActionName,
	type ActionOutput,
	type ActionReference,
	runAction,
} from './client';

const getModule = ( name: string ) => name.split( '.' )[ 0 ]!;

/** One memory for the whole app. */
export const queryClient = new QueryClient( {
	defaultOptions: {
		queries: {
			staleTime: 30_000,
			// Only when the server could not be reached or was broken.
			retry: ( count, error ) =>
				count < 2 &&
				error instanceof ActionError &&
				( error.isOffline || error.status >= 500 ),
			refetchOnWindowFocus: true,
			networkMode: 'always',
		},
		mutations: { networkMode: 'always' },
	},
} );

/**
 * Reads something for a screen.
 *
 * @param action            A reading action.
 * @param input             Its input.
 * @param options           More.
 * @param options.isEnabled Whether to read now.
 * @param options.interval  Milliseconds after which it is read again.
 * @param options.keepsOld  Whether the old answer stays until the new one is here,
 *                          so that a search field is not lost while typing.
 */
export function useAction< Name extends ActionName >(
	action: ActionReference< Name >,
	input: ActionInput< Name >,
	options: {
		isEnabled?: boolean;
		interval?: number;
		keepsOld?: boolean;
	} = {}
) {
	return useQuery< ActionOutput< Name >, Error >( {
		queryKey: [ getModule( action.name ), action.name, input ],
		queryFn: ( { signal } ) => runAction( action, input, { signal } ),
		enabled: options.isEnabled ?? true,
		refetchInterval: options.interval ?? false,
		placeholderData: options.keepsOld ? keepPreviousData : undefined,
	} );
}

type ListAction = {
	[ Name in ActionName ]: ActionOutput< Name > extends {
		items: Array< unknown >;
		next_cursor: string | null;
	}
		? Name
		: never;
}[ ActionName ];

export type ListItem< Name extends ListAction > =
	ActionOutput< Name >[ 'items' ][ number ];

/**
 * Reads a list page by page.
 *
 * @param action A listing action.
 * @param input  Filters and order.
 */
export function useListAction< Name extends ListAction >(
	action: ActionReference< Name >,
	input: ActionInput< Name >
) {
	return useInfiniteQuery( {
		queryKey: [ getModule( action.name ), action.name, 'list', input ],
		queryFn: ( { pageParam, signal } ) =>
			runAction(
				action,
				{ ...input, cursor: pageParam } as ActionInput< Name >,
				{ signal }
			),
		initialPageParam: '',
		getNextPageParam: ( page ) => page.next_cursor || undefined,
		// The old rows stay until the new ones are here: nothing jumps.
		placeholderData: keepPreviousData,
	} );
}

/**
 * Changes something. Lists and records of the same module are read again.
 *
 * @param action             A changing action.
 * @param options            More.
 * @param options.refreshes  Other modules that change, too.
 * @param options.onFinished Called with the answer.
 */
export function useChange< Name extends ActionName >(
	action: ActionReference< Name >,
	options: {
		refreshes?: string[];
		onFinished?: ( output: ActionOutput< Name > ) => void;
	} = {}
) {
	const client = useQueryClient();
	return useMutation< ActionOutput< Name >, Error, ActionInput< Name > >( {
		mutationFn: ( input ) => runAction( action, input ),
		onError: ( error ) => {
			// The screen has an old version: it reads the new one.
			if (
				error instanceof ActionError &&
				error.code === 'edit_conflict'
			) {
				void client.invalidateQueries( {
					queryKey: [ getModule( action.name ) ],
				} );
			}
		},
		onSuccess: async ( output ) => {
			options.onFinished?.( output );
			await Promise.all(
				[
					[ getModule( action.name ) ],
					// The numbers in the menu.
					[ 'platform', 'platform.get_updates' ],
					...( options.refreshes ?? [] ).map( ( module ) => [
						module,
					] ),
				].map( ( queryKey ) =>
					client.invalidateQueries( { queryKey } )
				)
			);
		},
	} );
}
