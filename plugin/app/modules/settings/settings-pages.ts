import {
	type SettingsGroup,
	type SettingsPage,
	settingsPages,
} from '@pressylo/app';
import { can } from '@pressylo/data';
import { __ } from '@wordpress/i18n';

/** Headings in the order of the screen. */
const getGroupLabels = (): [ SettingsGroup, string ][] => [
	[ 'publication', __( 'Publication', 'pressylo' ) ],
	[ 'content', __( 'Content and website', 'pressylo' ) ],
	[ 'audience', __( 'Audience and advertising', 'pressylo' ) ],
	[ 'messages', __( 'Messages', 'pressylo' ) ],
	[ 'system', __( 'System', 'pressylo' ) ],
];

/** Pages that this person may open, in their order. */
export const getAllowedPages = () =>
	settingsPages
		.getAll()
		.filter( ( { permission } ) => can( permission ) )
		.sort( ( a, b ) => a.order - b.order );

/**
 * Pages below their headings. Headings without a page are left out.
 *
 * @param pages Some pages in their order.
 */
export const groupPages = ( pages: SettingsPage[] ) =>
	getGroupLabels()
		.map( ( [ key, label ] ) => ( {
			key,
			label,
			pages: pages.filter( ( { group } ) => group === key ),
		} ) )
		.filter( ( group ) => group.pages.length );
