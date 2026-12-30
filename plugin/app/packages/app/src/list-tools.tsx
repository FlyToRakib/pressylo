/**
 * Search, filters and saved views above a list. On phones the filters wait
 * behind a button, so the list itself is on the first screen.
 */
import { formatNumber } from '@pressylo/data';
import {
	Button,
	type Choice,
	joinClasses,
	SearchField,
	SelectField,
} from '@pressylo/ui';
import { __, _n, sprintf } from '@wordpress/i18n';
import { SlidersHorizontal } from 'lucide-react';
import { useState } from 'react';
import { ColumnChoice } from './column-choice';
import { DateField } from './lazy-date-field';
import { SavedViews } from './saved-views';

export interface ListFilter {
	name: string;
	label: string;
	/** Left out for a day. */
	choices?: Choice[];
	/** What stands there when nothing is chosen, instead of "All". */
	emptyLabel?: string;
}

interface ListToolsProps {
	screen: string;
	searchLabel: string | undefined;
	/** What stands in the search field. */
	text: string;
	onSearch: ( text: string ) => void;
	filters: ListFilter[];
	/** Search, filters and order as they are now. */
	chosen: Record< string, string >;
	onChange: ( changes: Record< string, string > ) => void;
	/** Columns that can be chosen. */
	columns?: Array< { key: string; label: string } >;
}

const describeFilters = ( count: number ) =>
	count
		? sprintf(
				/* translators: %s: how many filters are used. */
				_n( '%s filter', '%s filters', count, 'pressylo' ),
				formatNumber( count )
			)
		: __( 'Filters', 'pressylo' );

export function ListTools( {
	screen,
	searchLabel,
	text,
	onSearch,
	filters,
	chosen,
	onChange,
	columns = [],
}: ListToolsProps ) {
	const [ isOpen, setIsOpen ] = useState( false );
	const count = filters.filter( ( { name } ) => chosen[ name ] ).length;
	return (
		<div className="mb-4 flex flex-wrap items-end gap-3">
			{ searchLabel && (
				<SearchField
					label={ searchLabel }
					value={ text }
					onChange={ onSearch }
					className="w-full sm:w-72"
				/>
			) }
			{ filters.length > 0 && (
				<Button
					icon={ SlidersHorizontal }
					aria-expanded={ isOpen }
					onPress={ () => setIsOpen( ! isOpen ) }
					className="flex-1 sm:hidden"
				>
					{ describeFilters( count ) }
				</Button>
			) }
			<div
				className={ joinClasses(
					'order-last w-full flex-wrap items-end gap-3 sm:contents',
					isOpen ? 'flex' : 'hidden'
				) }
			>
				{ filters.map( ( { name, label, choices, emptyLabel } ) =>
					choices ? (
						<SelectField
							key={ name }
							label={ label }
							choices={ [
								{
									value: '',
									label:
										emptyLabel ?? __( 'All', 'pressylo' ),
								},
								...choices,
							] }
							value={ chosen[ name ] ?? '' }
							onChange={ ( value ) =>
								onChange( { [ name ]: value } )
							}
							className="min-w-36 flex-1 sm:flex-none"
						/>
					) : (
						<DateField
							key={ name }
							label={ label }
							value={ chosen[ name ] ?? '' }
							onChange={ ( value ) =>
								onChange( { [ name ]: value } )
							}
						/>
					)
				) }
			</div>
			<SavedViews
				screen={ screen }
				settings={ chosen }
				onChoose={ ( settings ) =>
					onChange( {
						...Object.fromEntries(
							Object.keys( chosen ).map( ( name ) => [
								name,
								'',
							] )
						),
						...settings,
					} )
				}
			/>
			{ columns.length > 2 && (
				<ColumnChoice screen={ screen } columns={ columns } />
			) }
		</div>
	);
}
