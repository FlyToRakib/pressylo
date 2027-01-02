/**
 * Which items the menu shows to this person, and in which order.
 */
import { canOpen, type NavGroup, type NavItem, navItems } from '@pressylo/app';
import { getStart } from '@pressylo/data';
import { useRouterState } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';

export const getGroupLabels = (): Record< NavGroup, string > => ( {
	overview: __( 'Overview', 'pressylo' ),
	editorial: __( 'Editorial', 'pressylo' ),
	site: __( 'Site', 'pressylo' ),
	library: __( 'Library', 'pressylo' ),
	audience: __( 'Audience', 'pressylo' ),
	advertising: __( 'Advertising', 'pressylo' ),
	automation: __( 'Automation', 'pressylo' ),
	administration: __( 'Administration', 'pressylo' ),
} );
const GROUPS: NavGroup[] = [
	'overview',
	'editorial',
	'site',
	'library',
	'audience',
	'advertising',
	'automation',
	'administration',
];

export const getAllowedItems = () =>
	navItems
		.getAll()
		.filter( canOpen )
		.sort(
			( a, b ) =>
				GROUPS.indexOf( a.group ) - GROUPS.indexOf( b.group ) ||
				a.order - b.order
		);

/** In the order that the person has chosen. New items keep their place. */
export function orderItems( items: NavItem[], order: string[] ) {
	const places = new Map( order.map( ( key, place ) => [ key, place ] ) );
	return [ ...items ].sort( ( a, b ) => {
		const [ placeA, placeB ] = [ places.get( a.key ), places.get( b.key ) ];
		return a.group === b.group &&
			placeA !== undefined &&
			placeB !== undefined
			? placeA - placeB
			: 0;
	} );
}

/** The pinned items first, then the others in their groups. */
export const pinItems = ( items: NavItem[], pinned: string[] ) => ( {
	pinned: items.filter( ( { key } ) => pinned.includes( key ) ),
	others: items.filter( ( { key } ) => ! pinned.includes( key ) ),
} );

export const groupItems = ( items: NavItem[] ) =>
	GROUPS.map( ( group ) => ( {
		group,
		items: items.filter( ( item ) => item.group === group ),
	} ) );

/** Plan, Section 8.3. The first kind whose role somebody has is used. */
const PHONE_ITEMS: Array< { roles: string[]; items: string[] } > = [
	{
		roles: [ 'advertiser' ],
		items: [ 'home', 'campaigns', 'invoices' ],
	},
	{
		roles: [ 'advertising_manager', 'advertising_sales' ],
		items: [ 'home', 'campaigns', 'ad-reports', 'inbox' ],
	},
	{
		roles: [ 'reporter', 'contributor' ],
		items: [ 'home', 'articles', 'new-article', 'inbox' ],
	},
];
const EDITOR_ITEMS = [ 'home', 'articles', 'front-page', 'inbox' ];

const getWantedItems = () =>
	PHONE_ITEMS.find( ( { roles } ) =>
		roles.includes( getStart().account.roles[ 0 ] ?? '' )
	)?.items ?? EDITOR_ITEMS;

/** The items at the bottom of a phone, at most four beside "More". */
export function getPhoneItems( items: NavItem[] ) {
	const chosen = getWantedItems().flatMap( ( key ) =>
		items.filter( ( item ) => item.key === key )
	);
	const others = items.filter( ( item ) => ! chosen.includes( item ) );
	return [ ...chosen, ...others ].slice( 0, 4 );
}

/**
 * Whether an item is marked only on its own page. Home is, and so is an item
 * while a page below it is open that has its own item.
 *
 * @param to Where the item leads.
 */
export const useIsExact = ( to: string ) =>
	useRouterState( {
		select: ( { location } ) =>
			to === '/' ||
			navItems
				.getAll()
				.some(
					( other ) =>
						other.to.startsWith( `${ to }/` ) &&
						[ other.to, ...( other.alsoFor ?? [] ) ].some(
							( page ) =>
								`${ location.pathname }/`.startsWith(
									`${ page }/`
								)
						)
				),
	} );

/**
 * Whether one of the other pages of an item is open.
 *
 * @param alsoFor Addresses of these pages.
 */
export const useIsAlsoOpen = ( alsoFor: string[] = [] ) =>
	useRouterState( {
		select: ( { location } ) => alsoFor.includes( location.pathname ),
	} );
