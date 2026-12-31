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
import { ColleagueFilter } from './colleague-choice';
import { ColumnChoice } from './column-choice';
import { DateField } from './lazy-date-field';
import { SavedViews } from './saved-views';

export interface ListFilter {
	name: string;
	label: string;
	/** Left out for a day or a person. */
	choices?: Choice[];
	/** Finds a colleague by name. */
	isPerson?: boolean;
	/** What stands there when nothing is chosen, instead of "All". */
	emptyLabel?: string;
}

/** A view that everybody has, one press away. */
export interface ReadyView {
	label: string;
	settings: Record< string, string >;
}

interface ListToolsProps {
	screen: string;
	searchLabel: string | undefined;
	/** What stands in the search field. */
	text: string;
	onSearch: ( text: string ) => void;
	filters: ListFilter[];
	views?: ReadyView[];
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

/**
 * Whether exactly this view is shown.
 *
 * @param settings Filters of the view.
 * @param chosen   Filters that are used.
 */
const isSameView = (
	settings: Record< string, string >,
	chosen: Record< string, string >
) => {
	const names = Object.keys( settings );
	return (
		names.length === Object.keys( chosen ).length &&
		names.every( ( name ) => settings[ name ] === chosen[ name ] )
	);
};

export function ListTools( {
	screen,
	searchLabel,
	text,
	onSearch,
	filters,
	views = [],
	chosen,
	onChange,
	columns = [],
}: ListToolsProps ) {
	const [ isOpen, setIsOpen ] = useState( false );
	const count = filters.filter( ( { name } ) => chosen[ name ] ).length;
	const showView = ( settings: Record< string, string > ) =>
		onChange( {
			...Object.fromEntries(
				Object.keys( chosen ).map( ( name ) => [ name, '' ] )
			),
			...settings,
		} );
	return (
		<div className="mb-4 flex flex-wrap items-end gap-3">
			{ views.length > 0 && (
				<div
					role="group"
					aria-label={ __( 'Ready views', 'pressylo' ) }
					className="flex w-full flex-wrap gap-2"
				>
					{ views.map( ( { label, settings } ) => {
						const isOn = isSameView( settings, chosen );
						return (
							<button
								key={ label }
								type="button"
								aria-pressed={ isOn }
								onClick={ () =>
									showView( isOn ? {} : settings )
								}
								className={ joinClasses(
									'min-h-11 rounded-full border px-3.5 font-medium md:min-h-8',
									isOn
										? 'border-accent bg-accent-subtle text-accent-text'
										: 'border-line bg-card hover:border-line-strong'
								) }
							>
								{ label }
							</button>
						);
					} ) }
				</div>
			) }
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
				{ filters.map(
					( { name, label, choices, emptyLabel, isPerson } ) => {
						if ( isPerson ) {
							return (
								<ColleagueFilter
									key={ name }
									label={ label }
									value={ chosen[ name ] ?? '' }
									onChange={ ( value ) =>
										onChange( { [ name ]: value } )
									}
								/>
							);
						}
						return choices ? (
							<SelectField
								key={ name }
								label={ label }
								choices={ [
									{
										value: '',
										label:
											emptyLabel ??
											__( 'All', 'pressylo' ),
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
						);
					}
				) }
			</div>
			<SavedViews
				screen={ screen }
				settings={ chosen }
				onChoose={ showView }
			/>
			{ columns.length > 2 && (
				<ColumnChoice screen={ screen } columns={ columns } />
			) }
		</div>
	);
}
