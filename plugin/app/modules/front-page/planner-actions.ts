import {
	type ActionInput,
	type ActionOutput,
	defineAction,
} from '@pressylo/data';

export const getPage = defineAction( 'front_page.get_front_page', 'GET' );
export const saveDraft = defineAction(
	'front_page.save_front_page_draft',
	'POST'
);
export const publishPage = defineAction(
	'front_page.publish_front_page',
	'POST'
);
export const discardDraft = defineAction(
	'front_page.discard_front_page_draft',
	'POST'
);
export const listVersions = defineAction(
	'front_page.list_front_page_versions',
	'GET'
);
export const restoreVersion = defineAction(
	'front_page.restore_front_page_version',
	'POST'
);
export const getBreaking = defineAction( 'front_page.get_breaking_bar', 'GET' );
export const updateBreaking = defineAction(
	'front_page.update_breaking_bar',
	'POST'
);

export type Page = ActionOutput< 'front_page.get_front_page' >;
export type Zone = Page[ 'zones' ][ number ];
export type Placed = Zone[ 'placed' ][ number ];
type ZoneInput =
	ActionInput< 'front_page.save_front_page_draft' >[ 'zones' ][ number ];

/**
 * What the server saves of a zone.
 *
 * @param zone Zone as the server describes it.
 */
export const toInput = ( zone: Zone ): ZoneInput => ( {
	key: zone.key,
	name: zone.name,
	is_hidden: zone.is_hidden,
	fill_mode: zone.fill_mode as NonNullable< ZoneInput[ 'fill_mode' ] >,
	look: zone.look,
	count: zone.count,
	section_id: zone.section_id,
	coverage_id: zone.coverage_id,
	allows_repeats: zone.allows_repeats,
	placed: zone.placed.map( ( article ) => ( {
		article_id: article.id,
		headline: article.own_headline,
		pinned_until: article.pinned_until,
	} ) ),
} );
