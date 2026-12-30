/**
 * Moves one entry of a list.
 *
 * @param list List.
 * @param from Its place.
 * @param step 1 for later, -1 for earlier.
 */
export function moveEntry< Type >( list: Type[], from: number, step: number ) {
	const moved = [ ...list ];
	moved.splice( from + step, 0, ...moved.splice( from, 1 ) );
	return moved;
}
