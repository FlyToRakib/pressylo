/**
 * The one list of the app: search, filters, order, saved views and "show
 * more". Everything that is chosen stands in the address, so it can be shared
 * and the back button works.
 */
import {
	type ActionInput,
	type ActionReference,
	type ActionTypes,
	type ListItem,
	useListAction,
} from '@pressylo/data';
import {
	Button,
	Card,
	type Column,
	EmptyState,
	PageHeader,
	Skeleton,
	Table,
} from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { type LucideIcon, SearchX } from 'lucide-react';
import { type ReactNode, useEffect, useState } from 'react';
import { type Bulk, BulkBar } from './bulk-bar';
import { useShownColumns } from './column-choice';
import { useListState } from './list-state';
import { type ListFilter, ListTools, type ReadyView } from './list-tools';
import { Loaded } from './loaded';

type ListName = {
	[ Name in keyof ActionTypes ]: ActionTypes[ Name ][ 'output' ] extends {
		items: Array< unknown >;
		next_cursor: string | null;
	}
		? Name
		: never;
}[ keyof ActionTypes ];

interface ListPageProps< Name extends ListName > {
	/** Name for saved views. */
	screen: string;
	title: string;
	description?: string;
	action: ActionReference< Name >;
	/** Always sent. */
	fixedInput?: { filter?: Record< string, unknown > };
	columns: Array<
		Column< ListItem< Name > > & {
			sort?: string;
		}
	>;
	getKey?: ( item: ListItem< Name > ) => string | number;
	filters?: ListFilter[];
	/** Filters that only links set. */
	hiddenFilters?: string[];
	/** Label of the search field, when the list can be searched. */
	searchLabel?: string;
	/** Name of the filter behind it. */
	searchName?: string;
	actions?: ReactNode;
	/** Views that everybody has. */
	views?: ReadyView[];
	/** What can be done with many entries at once. */
	bulk?: Bulk< ListItem< Name > > | undefined;
	empty: {
		icon: LucideIcon;
		title: string;
		text: string;
		action?: ReactNode;
	};
	children?: ReactNode;
}

/**
 * A filter such as "custom_fields:color" belongs to the field "custom_fields".
 *
 * @param chosen Values by name.
 */
function nestValues( chosen: Record< string, string > ) {
	const input: Record< string, unknown > = {};
	for ( const [ name, value ] of Object.entries( chosen ) ) {
		const [ field = '', key ] = name.split( ':' );
		input[ field ] = key
			? { ...( input[ field ] as object ), [ key ]: value }
			: value;
	}
	return input;
}

/** Waits until somebody has stopped typing. */
function useSearchText( current: string, onChange: ( text: string ) => void ) {
	const [ text, setText ] = useState( current );
	useEffect( () => {
		if ( text === current ) {
			return;
		}
		const timer = setTimeout( () => onChange( text ), 300 );
		return () => clearTimeout( timer );
		// Only typing starts the clock.
		// eslint-disable-next-line react-hooks/exhaustive-deps
	}, [ text ] );
	useEffect( () => setText( current ), [ current ] );
	return [ text, setText ] as const;
}

/** The server knows an order as "title" or "-title". */
const getDirection = ( current: string | undefined, sort: string ) => {
	if ( current === sort ) {
		return 'ascending';
	}
	return current === `-${ sort }` ? 'descending' : 'none';
};

export function ListPage< Name extends ListName >( {
	screen,
	title,
	description,
	action,
	fixedInput,
	columns,
	getKey = ( item ) => ( item as { id: number } ).id,
	filters = [],
	hiddenFilters = [],
	searchLabel,
	searchName = 'search',
	actions,
	views = [],
	bulk,
	empty,
	children,
}: ListPageProps< Name > ) {
	const { state, change } = useListState();
	const filterNames = [
		searchName,
		...filters.map( ( { name } ) => name ),
		...hiddenFilters,
	];
	const chosen = Object.fromEntries(
		filterNames
			.filter( ( name ) => state[ name ] )
			.map( ( name ) => [ name, state[ name ]! ] )
	);
	const input = {
		...fixedInput,
		filter: { ...fixedInput?.filter, ...nestValues( chosen ) },
		...( state.sort && { sort: state.sort } ),
	};
	const list = useListAction( action, input as ActionInput< Name > );
	const [ text, setText ] = useSearchText(
		state[ searchName ] ?? '',
		( words ) => change( { [ searchName ]: words } )
	);
	const pages = ( list.data?.pages ?? [] ) as Array< {
		items: Array< ListItem< Name > >;
	} >;
	const items = pages.flatMap( ( page ) => page.items );
	const isFiltered = filterNames.some( ( name ) => state[ name ] );

	const question = JSON.stringify( input );
	const [ selection, setSelection ] = useState( {
		question,
		keys: new Set< string | number >(),
	} );
	// Another search shows other entries: what is not seen is not chosen.
	const keys =
		selection.question === question
			? selection.keys
			: new Set< string | number >();
	const choose = ( wanted: Iterable< string | number > ) =>
		setSelection( { question, keys: new Set( wanted ) } );
	const chosenItems = items.filter( ( item ) => keys.has( getKey( item ) ) );

	const shownColumns = useShownColumns( screen, columns );
	const sortable = shownColumns.map(
		( { sort, ...column } ): Column< ListItem< Name > > =>
			sort
				? {
						...column,
						sortDirection: getDirection( state.sort, sort ),
						onSort: () =>
							change( {
								sort: state.sort === sort ? `-${ sort }` : sort,
							} ),
					}
				: column
	);

	let content: ReactNode;
	if ( list.isPending ) {
		content = <Skeleton lines={ 8 } />;
	} else if ( list.isError ) {
		content = (
			<Loaded questions={ [ { ...list, data: undefined } ] }>
				{ () => null }
			</Loaded>
		);
	} else if ( ! items.length && isFiltered ) {
		content = (
			<EmptyState
				icon={ SearchX }
				title={ __( 'Nothing fits this search', 'pressylo' ) }
				action={
					<Button
						onPress={ () => {
							setText( '' );
							change(
								Object.fromEntries(
									filterNames.map( ( name ) => [ name, '' ] )
								)
							);
						} }
					>
						{ __( 'Remove search and filters', 'pressylo' ) }
					</Button>
				}
			/>
		);
	} else if ( ! items.length ) {
		content = (
			<EmptyState
				icon={ empty.icon }
				title={ empty.title }
				action={ empty.action }
			>
				{ empty.text }
			</EmptyState>
		);
	} else {
		content = (
			<Table
				label={ title }
				columns={ sortable }
				items={ items }
				getKey={ getKey }
				hasMore={ list.hasNextPage }
				isLoadingMore={ list.isFetchingNextPage }
				onLoadMore={ () => void list.fetchNextPage() }
				{ ...( bulk &&
					bulk.steps.length > 0 && {
						chosen: keys,
						getName: bulk.getName,
						onChoose: ( key: string | number, isChosen: boolean ) =>
							choose(
								isChosen
									? [ ...keys, key ]
									: [ ...keys ].filter(
											( one ) => one !== key
										)
							),
					} ) }
			/>
		);
	}

	return (
		<>
			<PageHeader
				title={ title }
				description={ description }
				actions={ actions }
			/>
			{ children }
			{ ( searchLabel || filters.length > 0 ) && (
				<ListTools
					screen={ screen }
					searchLabel={ searchLabel }
					text={ text }
					onSearch={ setText }
					filters={ filters }
					views={ views }
					chosen={ chosen }
					onChange={ change }
					columns={ columns.filter( ( { label } ) => label ) }
				/>
			) }
			<Card isFlush>
				<div
					className={ list.isPlaceholderData ? 'opacity-60' : '' }
					aria-busy={ list.isFetching }
				>
					{ content }
				</div>
			</Card>
			{ bulk && chosenItems.length > 0 && (
				<>
					<div className="h-4" />
					<BulkBar
						items={ chosenItems }
						hasAll={ chosenItems.length === items.length }
						bulk={ bulk }
						onChooseAll={ () => choose( items.map( getKey ) ) }
						onClear={ () => choose( [] ) }
					/>
				</>
			) }
		</>
	);
}
