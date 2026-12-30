/**
 * Sections and desks, for every screen that lets people choose one.
 */
import { defineAction, useAction } from '@pressylo/data';

const listSections = defineAction( 'taxonomy.list_sections', 'GET' );
const listDesks = defineAction( 'taxonomy.list_desks', 'GET' );

interface Section {
	id: number;
	name: string;
	parent_id: number;
}

/**
 * Puts each section below the one it belongs to.
 *
 * @param sections All of them.
 */
export function orderSections< Type extends Section >( sections: Type[] ) {
	const ids = new Set( sections.map( ( { id } ) => id ) );
	const collect = (
		isWanted: ( section: Type ) => boolean,
		level: number
	): Array< Type & { level: number } > =>
		sections
			.filter( isWanted )
			.flatMap( ( section ) => [
				{ ...section, level },
				...collect(
					( { parent_id: parent } ) => parent === section.id,
					level + 1
				),
			] );
	// A section whose parent is missing stands at the top.
	return collect( ( { parent_id: parent } ) => ! ids.has( parent ), 0 );
}

export function useSectionChoices() {
	const { data } = useAction( listSections, {} );
	return orderSections( data?.items ?? [] ).map(
		( { id, name, level } ) => ( {
			value: String( id ),
			label: '– '.repeat( level ) + name,
		} )
	);
}

export function useDeskChoices() {
	const { data } = useAction( listDesks, {} );
	return ( data?.items ?? [] ).map( ( { id, name } ) => ( {
		value: String( id ),
		label: name,
	} ) );
}
