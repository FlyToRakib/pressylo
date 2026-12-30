/* eslint-disable jsx-a11y/no-redundant-roles, jsx-a11y/no-interactive-element-to-noninteractive-role --
   Browsers forget what a table is when CSS changes its display. The roles say it again. */
/**
 * A table that becomes a list of short cards when there is little space.
 */
import { __, sprintf } from '@wordpress/i18n';
import type { ReactNode } from 'react';
import { Button } from './button';
import { Checkbox } from './form-parts';
import { joinClasses } from './join-classes';
import { keepSigns } from './keep-signs';

export interface Column< Item > {
	key: string;
	label: string;
	render: ( item: Item ) => ReactNode;
	/** Numbers stand on the right, so they can be compared. */
	isNumber?: boolean;
	/** The first column names the row. In a card it is the headline. */
	isTitle?: boolean;
	/** Not shown in a card, and only on a wide screen when there are many columns. */
	isExtra?: boolean;
	onSort?: () => void;
	sortDirection?: 'ascending' | 'descending' | 'none';
}

interface TableProps< Item > {
	label: string;
	columns: Column< Item >[];
	items: Item[];
	getKey: ( item: Item ) => string | number;
	/** Rows that are chosen, when rows can be chosen. */
	chosen?: ReadonlySet< string | number >;
	onChoose?: ( key: string | number, isChosen: boolean ) => void;
	/** Names a row for people who do not see it. */
	getName?: ( item: Item ) => string;
	/** A last line with the sums. */
	total?: Item | undefined;
	hasMore?: boolean;
	isLoadingMore?: boolean;
	onLoadMore?: () => void;
}

/** With more columns the less important ones need a wide screen. */
const MOST_COLUMNS = 6;

const CARD_ROW =
	'@max-2xl:grid @max-2xl:grid-cols-[1fr_auto] @max-2xl:gap-x-3 @max-2xl:gap-y-1 @max-2xl:px-4 @max-2xl:py-3';

/** In a card nobody sees the head of the table, so the value has its name. */
const hasCardLabel = < Item, >( column: Column< Item >, item: Item ) =>
	! column.isTitle && column.label !== '' && Boolean( column.render( item ) );

function CellContent< Item >( {
	column,
	item,
}: {
	column: Column< Item >;
	item: Item;
} ) {
	return (
		<>
			{ hasCardLabel( column, item ) && (
				<span
					aria-hidden
					className="hidden text-[13px] text-muted @max-2xl:block"
				>
					{ column.label }
				</span>
			) }
			{ hasCardLabel( column, item ) ? (
				<div className="min-w-0">
					{ keepSigns( column.render( item ) ) }
				</div>
			) : (
				keepSigns( column.render( item ) )
			) }
		</>
	);
}

export function Table< Item >( {
	label,
	columns,
	items,
	getKey,
	chosen,
	onChoose,
	getName = () => '',
	total,
	hasMore,
	isLoadingMore,
	onLoadMore,
}: TableProps< Item > ) {
	const extraClass = columns.length > MOST_COLUMNS && '@max-4xl:hidden';
	return (
		<div className="@container">
			{ /* The roles stay the ones of a table when the look changes. */ }
			<div className="overflow-x-auto">
				<table
					role="table"
					aria-label={ label }
					className="w-full border-collapse text-start @max-2xl:block"
				>
					<thead role="rowgroup" className="@max-2xl:sr-only">
						<tr role="row">
							{ columns.map( ( column ) => (
								<th
									key={ column.key }
									role="columnheader"
									scope="col"
									aria-sort={ column.sortDirection }
									className={ joinClasses(
										'border-b border-line px-4 py-2.5 text-[13px] font-medium whitespace-nowrap text-muted',
										column.isNumber
											? 'text-end'
											: 'text-start',
										column.isExtra && extraClass
									) }
								>
									{ column.onSort ? (
										<button
											type="button"
											onClick={ column.onSort }
											className="rounded-sm font-semibold hover:text-ink"
										>
											{ column.label }
											<span aria-hidden>
												{ column.sortDirection ===
													'ascending' && ' ↑' }
												{ column.sortDirection ===
													'descending' && ' ↓' }
											</span>
										</button>
									) : (
										column.label || (
											<span className="sr-only">
												{ __( 'Actions', 'pressylo' ) }
											</span>
										)
									) }
								</th>
							) ) }
						</tr>
					</thead>
					<tbody role="rowgroup" className="@max-2xl:block">
						{ [ ...items, ...( total ? [ total ] : [] ) ].map(
							( item ) => (
								<tr
									key={
										item === total
											? 'total'
											: getKey( item )
									}
									role="row"
									className={ joinClasses(
										'border-b border-line last:border-b-0 hover:bg-page',
										item === total &&
											'bg-page font-semibold',
										CARD_ROW
									) }
								>
									{ columns.map( ( column ) => (
										<td
											key={ column.key }
											role="cell"
											className={ joinClasses(
												'px-4 py-2.5 align-middle @max-2xl:block @max-2xl:p-0',
												column.isNumber &&
													'text-end tabular-nums',
												column.isTitle
													? '@max-2xl:col-start-1'
													: '@max-2xl:col-span-2 @max-2xl:text-start @max-2xl:empty:hidden',
												hasCardLabel( column, item ) &&
													'@max-2xl:grid @max-2xl:grid-cols-[7.5rem_minmax(0,1fr)] @max-2xl:items-center @max-2xl:gap-x-3',
												column.isExtra &&
													'@max-2xl:hidden!',
												column.isExtra && extraClass
											) }
										>
											{ column === columns[ 0 ] &&
											onChoose ? (
												<div className="flex items-center gap-3">
													<Checkbox
														isSelected={
															chosen?.has(
																getKey( item )
															) ?? false
														}
														onChange={ (
															isChosen
														) =>
															onChoose(
																getKey( item ),
																isChosen
															)
														}
														label={ sprintf(
															/* translators: %s: name of a record. */
															__(
																'Choose %s',
																'pressylo'
															),
															getName( item )
														) }
													/>
													<div className="min-w-0 flex-1">
														{ keepSigns(
															column.render(
																item
															)
														) }
													</div>
												</div>
											) : (
												<CellContent
													column={ column }
													item={ item }
												/>
											) }
										</td>
									) ) }
								</tr>
							)
						) }
					</tbody>
				</table>
			</div>
			{ hasMore && (
				<div className="border-t border-line p-3 text-center">
					<Button
						kind="quiet"
						onPress={ () => onLoadMore?.() }
						isPending={ isLoadingMore ?? false }
					>
						{ __( 'Show more', 'pressylo' ) }
					</Button>
				</div>
			) }
		</div>
	);
}
