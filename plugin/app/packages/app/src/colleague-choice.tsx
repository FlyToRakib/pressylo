/**
 * Finds people of the newsroom by their name.
 */
import { defineAction, useAction } from '@pressylo/data';
import { useState } from 'react';
import { type Found, SearchChoice } from './search-choice';

const listColleagues = defineAction( 'accounts.list_colleagues', 'GET' );

/**
 * Somebody whose number stands in the address, for a filter of a list.
 *
 * @param props          Properties.
 * @param props.label    What the person is, e.g. "Author".
 * @param props.value    Number of the person, or empty.
 * @param props.onChange Called with the new number.
 */
export function ColleagueFilter( {
	label,
	value,
	onChange,
}: {
	label: string;
	value: string;
	onChange: ( value: string ) => void;
} ) {
	const [ known, setKnown ] = useState< Found[] >( [] );
	const isKnown = known.some( ( { id } ) => String( id ) === value );
	const { data } = useAction(
		listColleagues,
		{ user_id: Number( value ) },
		{ isEnabled: value !== '' && ! isKnown }
	);
	const chosen = [ ...known, ...( data?.items ?? [] ) ].filter(
		( { id } ) => String( id ) === value
	);
	return (
		<div className="min-w-48 flex-1 sm:w-56 sm:flex-none">
			<ColleagueChoice
				label={ label }
				chosen={ chosen.slice( 0, 1 ) }
				onChange={ ( people ) => {
					setKnown( people );
					onChange( String( people[ 0 ]?.id ?? '' ) );
				} }
			/>
		</div>
	);
}

export function ColleagueChoice( {
	error,
	...props
}: {
	label: string;
	help?: string;
	chosen: Found[];
	onChange: ( chosen: Found[] ) => void;
	/** Without it only one can be chosen. */
	most?: number;
	/** What is wrong with the choice. */
	error?: string | undefined;
} ) {
	const [ text, setText ] = useState( '' );
	const found = useAction(
		listColleagues,
		{ search: text },
		{ isEnabled: text.length > 1, keepsOld: true }
	);
	return (
		<div className="grid gap-1.5">
			<SearchChoice
				{ ...props }
				onSearch={ setText }
				found={ found.data?.items ?? [] }
				isSearching={ found.isFetching }
				error={ found.error }
			/>
			{ error && (
				<p className="text-[13px] font-medium text-danger">{ error }</p>
			) }
		</div>
	);
}
