import { type NavItem, usePreferences } from '@pressylo/app';
import { getStart } from '@pressylo/data';
import { Button, IconButton, PublicationLogo, joinClasses } from '@pressylo/ui';
import { Link, useRouterState } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import {
	ChevronDown,
	ChevronsLeft,
	ChevronsRight,
	SlidersHorizontal,
} from 'lucide-react';
import { useState } from 'react';
import {
	getGroupLabels,
	groupItems,
	pinItems,
	useIsAlsoOpen,
	useIsExact,
} from './navigation';

interface SidebarProps {
	items: NavItem[];
	counters: Record< string, number >;
	/** Only pictures. */
	isSmall: boolean;
	/** In the drawer of a phone. */
	isDrawer?: boolean;
	onNavigate?: () => void;
	onToggle: () => void;
	onCustomize: () => void;
}

export const PublicationName = ( { isSmall }: { isSmall: boolean } ) => {
	const {
		publication_name: name,
		logo_url: url,
		logo_dark_url: darkUrl,
		mark_url: mark,
	} = getStart();
	return (
		<>
			<PublicationLogo
				name={ name }
				url={ mark || url }
				darkUrl={ mark ? '' : darkUrl }
			/>
			<span
				title={ name }
				className={
					isSmall
						? 'sr-only'
						: 'line-clamp-2 min-w-0 leading-tight font-semibold'
				}
			>
				{ name }
			</span>
		</>
	);
};

function SidebarLink( {
	item: { label, icon: Icon, to, alsoFor },
	count,
	isSmall,
	onNavigate,
}: {
	item: NavItem;
	count: number;
	isSmall: boolean;
	onNavigate: ( () => void ) | undefined;
} ) {
	const isExact = useIsExact( to );
	const isAlsoOpen = useIsAlsoOpen( alsoFor );
	return (
		<Link
			to={ to }
			aria-current={ isAlsoOpen ? 'page' : undefined }
			activeOptions={ { exact: isExact, includeSearch: false } }
			onClick={ onNavigate }
			title={ isSmall ? label : undefined }
			className={ joinClasses(
				'relative flex min-h-11 items-center gap-2.5 rounded-md px-2 text-muted transition-colors hover:bg-sunken md:min-h-9',
				'aria-[current=page]:bg-accent-subtle aria-[current=page]:font-semibold aria-[current=page]:text-accent-text',
				isSmall && 'justify-center'
			) }
		>
			<Icon size={ 18 } aria-hidden className="shrink-0" />
			<span className={ isSmall ? 'sr-only' : 'truncate' }>
				{ label }
			</span>
			{ count > 0 && (
				<span
					className={ joinClasses(
						'text-xs font-semibold text-accent-text',
						isSmall ? 'absolute end-0.5 top-0' : 'ms-auto'
					) }
				>
					{ count > 99 ? '99+' : count }
				</span>
			) }
		</Link>
	);
}

function SidebarGroup( {
	group,
	items,
	...props
}: Pick< SidebarProps, 'items' | 'counters' | 'isSmall' | 'onNavigate' > & {
	group: ReturnType< typeof groupItems >[ number ][ 'group' ];
} ) {
	const { preferences, change } = usePreferences();
	const { open_groups: open } = preferences;
	const path = useRouterState( {
		select: ( { location } ) => location.pathname,
	} );
	const [ openedAt, setOpenedAt ] = useState( '' );
	// The group of the open page unfolds, until somebody folds it there.
	const isHere =
		openedAt !== path &&
		items.some( ( { to } ) => `${ path }/`.startsWith( `${ to }/` ) );
	const isOpen = isHere || open.includes( group );
	if ( ! items.length ) {
		return null;
	}
	const count = items.reduce(
		( sum, { counter } ) => sum + ( props.counters[ counter ?? '' ] ?? 0 ),
		0
	);
	return (
		<div className="mb-1 grid grid-cols-1">
			{ ! props.isSmall && (
				<button
					type="button"
					aria-expanded={ isOpen }
					onClick={ () => {
						const others = open.filter(
							( other ) => other !== group
						);
						setOpenedAt( path );
						change( {
							open_groups: isOpen ? others : [ ...others, group ],
						} );
					} }
					className="flex items-center justify-between rounded-md px-2 pt-2.5 pb-1 text-xs font-semibold text-subtle"
				>
					{ getGroupLabels()[ group ] }
					{ ! isOpen && count > 0 && (
						<span className="ms-auto me-2 text-accent-text">
							{ count > 99 ? '99+' : count }
						</span>
					) }
					<ChevronDown
						size={ 14 }
						aria-hidden
						className={ isOpen ? '' : '-rotate-90 rtl:rotate-90' }
					/>
				</button>
			) }
			{ ( isOpen || props.isSmall ) &&
				items.map( ( item ) => (
					<SidebarLink
						key={ item.key }
						item={ item }
						count={ props.counters[ item.counter ?? '' ] ?? 0 }
						isSmall={ props.isSmall }
						onNavigate={ props.onNavigate }
					/>
				) ) }
		</div>
	);
}

export function Sidebar( {
	items,
	isSmall,
	isDrawer,
	onToggle,
	onCustomize,
	...props
}: SidebarProps ) {
	const { pinned, others } = pinItems(
		items,
		usePreferences().preferences.pinned_items
	);
	return (
		<div className="flex min-h-0 flex-1 flex-col">
			{ ! isDrawer && (
				<div className="flex h-14 shrink-0 items-center gap-2.5 border-b border-line px-3">
					<PublicationName isSmall={ isSmall } />
				</div>
			) }
			<nav
				aria-label={ __( 'Main menu', 'pressylo' ) }
				className={ joinClasses(
					// Hidden words inside must not make the page longer.
					'relative min-h-0 flex-1 overflow-y-auto',
					isDrawer ? '-mx-2' : 'p-2'
				) }
			>
				{ pinned.length > 0 && (
					<div className="mb-1 grid">
						{ ! isSmall && (
							<p className="px-2 pt-2.5 pb-1 text-xs font-semibold text-subtle">
								{ __( 'Pinned', 'pressylo' ) }
							</p>
						) }
						{ pinned.map( ( item ) => (
							<SidebarLink
								key={ item.key }
								item={ item }
								count={
									props.counters[ item.counter ?? '' ] ?? 0
								}
								isSmall={ isSmall }
								onNavigate={ props.onNavigate }
							/>
						) ) }
					</div>
				) }
				{ groupItems( others ).map( ( { group, items: inGroup } ) => (
					<SidebarGroup
						key={ group }
						group={ group }
						items={ inGroup }
						isSmall={ isSmall }
						{ ...props }
					/>
				) ) }
			</nav>
			<div
				className={ joinClasses(
					'flex shrink-0 border-t border-line p-2',
					isSmall ? 'flex-col items-center' : 'justify-between'
				) }
			>
				{ isDrawer ? (
					<Button
						kind="quiet"
						icon={ SlidersHorizontal }
						onPress={ onCustomize }
					>
						{ __( 'Customize the menu', 'pressylo' ) }
					</Button>
				) : (
					<IconButton
						icon={ SlidersHorizontal }
						label={ __( 'Customize the menu', 'pressylo' ) }
						onPress={ onCustomize }
					/>
				) }
				{ ! isDrawer && (
					<IconButton
						icon={ isSmall ? ChevronsRight : ChevronsLeft }
						label={
							isSmall
								? __( 'Open the menu', 'pressylo' )
								: __( 'Close the menu', 'pressylo' )
						}
						onPress={ onToggle }
						className="hidden rtl:rotate-180 lg:grid"
					/>
				) }
			</div>
		</div>
	);
}
