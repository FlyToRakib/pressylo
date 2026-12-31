import type { Placed, Zone } from './planner-actions';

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

/**
 * Puts an article into a block, in front of another one. It is taken out of
 * the block where it was.
 *
 * @param zones   All blocks.
 * @param article Article.
 * @param key     Where it goes.
 * @param index   Its new place.
 */
export function placeArticle(
	zones: Zone[],
	article: Placed,
	key: string,
	index: number
): Zone[] {
	return zones.map( ( zone ) => {
		const old = zone.placed.findIndex( ( { id } ) => id === article.id );
		const placed = zone.placed.filter( ( { id } ) => id !== article.id );
		if ( zone.key !== key ) {
			return old < 0 ? zone : { ...zone, placed };
		}
		// What stood before it has moved up.
		const isLater = old >= 0 && old < index;
		placed.splice( isLater ? index - 1 : index, 0, article );
		return fitToArticles( { ...zone, placed } );
	} );
}

/**
 * A block with chosen articles shows them, and has room for all of them.
 *
 * @param zone Block.
 */
export const fitToArticles = ( zone: Zone ): Zone => ( {
	...zone,
	fill_mode:
		zone.placed.length && zone.fill_mode === 'newest'
			? 'mixed'
			: zone.fill_mode,
	count: Math.min( zone.max, Math.max( zone.count, zone.placed.length ) ),
} );

/**
 * Whether one more article fits into a block.
 *
 * @param zone    Block.
 * @param article Article. One that is already there needs no room.
 */
export const hasRoom = ( zone: Zone, article?: Placed ) =>
	zone.takes_articles &&
	! zone.is_hidden &&
	( zone.placed.length < zone.max ||
		zone.placed.some( ( { id } ) => id === article?.id ) );
