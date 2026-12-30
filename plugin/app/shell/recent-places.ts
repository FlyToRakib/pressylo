/**
 * What was opened last, for the search. It is kept only in this tab: names of
 * people must not stay on a computer that others use.
 */
import { getStart } from '@pressylo/data';

interface Place {
	to: string;
	label: string;
}

const KEY = 'pressylo_recent_places';
const MOST = 6;

const getKey = () => `${ KEY }_${ getStart().account.id }`;

export function getRecentPlaces(): Place[] {
	try {
		return JSON.parse( sessionStorage.getItem( getKey() ) ?? '[]' );
	} catch {
		return [];
	}
}

/**
 * Remembers a page.
 *
 * @param place Address and headline.
 */
export function rememberPlace( place: Place ) {
	try {
		sessionStorage.setItem(
			getKey(),
			JSON.stringify(
				[
					place,
					...getRecentPlaces().filter(
						( { to } ) => to !== place.to
					),
				].slice( 0, MOST + 1 )
			)
		);
	} catch {
		// Without storage there are no last pages.
	}
}
