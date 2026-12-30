/**
 * Finds people of the newsroom by their name.
 */
import { defineAction, useAction } from '@pressylo/data';
import { useState } from 'react';
import { type Found, SearchChoice } from './search-choice';

const listColleagues = defineAction( 'accounts.list_colleagues', 'GET' );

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
