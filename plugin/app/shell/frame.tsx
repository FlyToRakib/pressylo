/**
 * What stays on the screen all the time: menu, top bar and phone bar.
 */
import { type NavItem, usePreferences } from '@pressylo/app';
import { defineAction, getStart, useAction } from '@pressylo/data';
import { Dialog, joinClasses } from '@pressylo/ui';
import { Link, Outlet, useRouterState } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import { Menu as MenuIcon } from 'lucide-react';
import { lazy, Suspense, useEffect, useRef, useState } from 'react';
import {
	getAllowedItems,
	getPhoneItems,
	orderItems,
	useIsExact,
} from './navigation';
import { rememberPlace } from './recent-places';
import { useShortcuts } from './shortcuts';
import { Sidebar } from './sidebar';
import { StateNotices } from './state-notices';
import { PageTop } from './page-top';
import { useNewMessages } from './use-new-messages';

const CommandPalette = lazy(
	() =>
		import( /* webpackChunkName: "command-palette" */ './command-palette' )
);
const CustomizeMenu = lazy(
	() => import( /* webpackChunkName: "customize-menu" */ './customize-menu' )
);
const ShortcutList = lazy(
	() => import( /* webpackChunkName: "shortcut-list" */ './shortcut-list' )
);

const PageHelp = lazy(
	() => import( /* webpackChunkName: "page-help" */ './page-help' )
);
const Tour = lazy( () => import( /* webpackChunkName: "tour" */ './tour' ) );

const FIRST_TOUR = 'newsroom';
const getUpdates = defineAction( 'platform.get_updates', 'GET' );
const POLL_SECONDS = 60;

export type Layer =
	'search' | 'menu' | 'customize' | 'shortcuts' | 'help' | 'tour' | null;

/** After a change of page, the headline is read aloud and gets the focus. */
function useHeadlineFocus() {
	const path = useRouterState( {
		select: ( { location } ) => location.pathname,
	} );
	const isFirst = useRef( true );
	useEffect( () => {
		if ( isFirst.current ) {
			isFirst.current = false;
			return;
		}
		// The screen may still be loading.
		const timer = setTimeout( () => {
			const headline = document.querySelector< HTMLElement >( 'main h1' );
			// Not when somebody already types, or the screen chose a better place.
			if (
				! headline?.ownerDocument.activeElement?.matches(
					'main :not(a, button)'
				)
			) {
				headline?.focus( { preventScroll: true } );
			}
			if ( path !== '/' && headline?.textContent ) {
				rememberPlace( { to: path, label: headline.textContent } );
			}
			document.title = [
				headline?.textContent,
				getStart().publication_name,
			]
				.filter( Boolean )
				.join( ' · ' );
		}, 150 );
		return () => clearTimeout( timer );
	}, [ path ] );
}

function PhoneLink( { item: { label, icon: Icon, to } }: { item: NavItem } ) {
	return (
		<Link
			to={ to }
			activeOptions={ { exact: useIsExact( to ), includeSearch: false } }
			className="grid min-h-14 min-w-0 content-center justify-items-center gap-0.5 px-0.5 text-[11px] text-muted aria-[current=page]:font-semibold aria-[current=page]:text-accent-text"
		>
			<Icon size={ 20 } aria-hidden />
			<span className="max-w-full truncate">{ label }</span>
		</Link>
	);
}

export function Frame() {
	const { preferences, change } = usePreferences();
	const path = useRouterState( {
		select: ( { location } ) => location.pathname,
	} );
	const [ layer, setLayer ] = useState< Layer >( null );
	const needsTour = ! preferences.seen_tours.includes( FIRST_TOUR );
	useEffect( () => {
		// Somebody who follows a link to another page came to do something.
		if ( needsTour && path === '/' ) {
			setLayer( 'tour' );
		}
	}, [ needsTour, path ] );
	const updates = useAction(
		getUpdates,
		{},
		{ interval: POLL_SECONDS * 1000 }
	).data;
	useNewMessages( updates?.counters.notifications );
	useHeadlineFocus();
	useShortcuts( setLayer );

	const items = orderItems( getAllowedItems(), preferences.item_order );
	const shown = items.filter(
		( { key } ) => ! preferences.hidden_items.includes( key )
	);
	const isSmall = preferences.is_sidebar_small;
	const sidebar = {
		items: shown,
		counters: updates?.counters ?? {},
		onToggle: () => change( { is_sidebar_small: ! isSmall } ),
		onCustomize: () => setLayer( 'customize' ),
	};
	const close = () => setLayer( null );
	return (
		<>
			<a
				href="#content"
				onClick={ ( event ) => {
					// With addresses behind "#", a real jump would open a page.
					event.preventDefault();
					document.getElementById( 'content' )?.focus();
				} }
				className="fixed start-3 top-3 z-50 -translate-y-20 rounded-md bg-accent px-4 py-2 font-semibold text-white focus:translate-y-0"
			>
				{ __( 'Skip to the content', 'pressylo' ) }
			</a>
			<div className="flex min-h-dvh">
				<aside
					className={ joinClasses(
						'sticky top-0 hidden h-dvh w-14 shrink-0 flex-col border-e border-line bg-card md:flex print:hidden',
						! isSmall && 'lg:w-60'
					) }
				>
					<div
						className={ joinClasses(
							'hidden min-h-0 flex-1',
							! isSmall && 'lg:flex'
						) }
					>
						<Sidebar { ...sidebar } isSmall={ false } />
					</div>
					<div
						className={ joinClasses(
							'flex min-h-0 flex-1',
							! isSmall && 'lg:hidden'
						) }
					>
						<Sidebar { ...sidebar } isSmall />
					</div>
				</aside>
				<div className="flex min-w-0 flex-1 flex-col">
					<div className="contents print:hidden">
						<PageTop
							unreadCount={ updates?.counters.notifications ?? 0 }
							onOpen={ setLayer }
						/>
						<StateNotices
							version={ updates?.version }
							sessionSeconds={ updates?.session_seconds }
						/>
					</div>
					<main
						id="content"
						tabIndex={ -1 }
						className="flex-1 p-4 pb-24 outline-none md:p-6 md:pb-6 print:p-0"
					>
						<Outlet />
					</main>
				</div>
			</div>
			<nav
				aria-label={ __( 'Phone menu', 'pressylo' ) }
				className="fixed inset-x-0 bottom-0 z-20 grid auto-cols-fr grid-flow-col border-t border-line bg-card pb-[env(safe-area-inset-bottom)] md:hidden print:hidden"
			>
				{ getPhoneItems( shown ).map( ( item ) => (
					<PhoneLink key={ item.key } item={ item } />
				) ) }
				<button
					type="button"
					onClick={ () => setLayer( 'menu' ) }
					className="grid min-h-14 content-center justify-items-center gap-0.5 text-[11px] text-muted"
				>
					<MenuIcon size={ 20 } aria-hidden />
					{ __( 'More', 'pressylo' ) }
				</button>
			</nav>
			<Dialog
				title={ getStart().publication_name }
				kind="menu-drawer"
				isOpen={ layer === 'menu' }
				onClose={ close }
			>
				<Sidebar
					{ ...sidebar }
					isSmall={ false }
					isDrawer
					onNavigate={ close }
				/>
			</Dialog>
			<Suspense>
				{ layer === 'search' && <CommandPalette onClose={ close } /> }
				{ layer === 'customize' && <CustomizeMenu onClose={ close } /> }
				{ layer === 'help' && (
					<PageHelp
						onClose={ close }
						onStartTour={ () => setLayer( 'tour' ) }
					/>
				) }
				{ layer === 'tour' && (
					<Tour
						onClose={ () => {
							close();
							if (
								! preferences.seen_tours.includes( FIRST_TOUR )
							) {
								change( {
									seen_tours: [
										...preferences.seen_tours,
										FIRST_TOUR,
									],
								} );
							}
						} }
					/>
				) }
				{ layer === 'shortcuts' && <ShortcutList onClose={ close } /> }
			</Suspense>
		</>
	);
}
