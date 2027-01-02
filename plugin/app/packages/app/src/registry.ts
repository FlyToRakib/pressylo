/**
 * What modules add to the app.
 */
import type { LucideIcon } from 'lucide-react';
import type { ComponentType } from 'react';

type LoadScreen = () => Promise< { default: ComponentType } >;

export interface Route {
	/** Below the Newsroom, e.g. "people/$id". */
	path: string;
	load: LoadScreen;
	/** Without it the person sees "no access". */
	permission?: string;
}

export type NavGroup =
	| 'overview'
	| 'editorial'
	| 'site'
	| 'library'
	| 'audience'
	| 'advertising'
	| 'automation'
	| 'administration';

export interface NavItem {
	key: string;
	label: string;
	icon: LucideIcon;
	to: string;
	/** Other pages that are opened from there, and for which it is marked too. */
	alsoFor?: string[];
	group: NavGroup;
	/** Smaller numbers come first. */
	order: number;
	permission?: string;
	/** Name of the number that the server counts. */
	counter?: string;
}

export interface Command {
	key: string;
	label: string;
	icon: LucideIcon;
	to: string;
	permission?: string;
	/** Also in the menu "+ New". */
	isNew?: boolean;
	/** A button of its own in the top bar. For what cannot wait. */
	isUrgent?: boolean;
	/** One letter: opened with "N" and then this letter. */
	shortcut?: string;
}

export type SettingsGroup =
	'publication' | 'content' | 'audience' | 'messages' | 'system';

export interface SettingsPage {
	/** Address below "settings". */
	key: string;
	label: string;
	/** Below which heading it stands. */
	group: SettingsGroup;
	icon: LucideIcon;
	load: LoadScreen;
	/** Within the group. Smaller numbers come first. */
	order: number;
	permission: string;
	/** Other words with which people look for it. */
	keywords?: string;
}

export interface Widget {
	key: string;
	component: ComponentType;
	order: number;
	/** Wide ones stand on the left. */
	isWide?: boolean;
	permission?: string;
}

export interface HelpArticle {
	key: string;
	title: string;
	/** Short sentences. Several are shown as numbered steps. */
	steps: string[];
	/** Other words with which people look for it. */
	keywords?: string;
	permission?: string;
}

export interface HelpTopic {
	key: string;
	/** Beginning of the pages that it explains, e.g. "/people". */
	path: string;
	load: () => Promise< { default: () => HelpArticle[] } >;
}

function createRegistry< Entry >( getKey: ( entry: Entry ) => string ) {
	const entries = new Map< string, Entry >();
	return {
		add: ( ...added: Entry[] ) =>
			added.forEach( ( entry ) => {
				const key = getKey( entry );
				if ( entries.has( key ) ) {
					throw new Error( `"${ key }" is already registered.` );
				}
				entries.set( key, entry );
			} ),
		getAll: () => [ ...entries.values() ],
	};
}

const byKey = ( { key }: { key: string } ) => key;
export const routes = createRegistry< Route >( ( { path } ) => path );
export const navItems = createRegistry< NavItem >( byKey );
export const commands = createRegistry< Command >( byKey );
export const settingsPages = createRegistry< SettingsPage >( byKey );
export const widgets = createRegistry< Widget >( byKey );
export const helpTopics = createRegistry< HelpTopic >( byKey );

export const registerRoutes = routes.add;
export const registerNavItems = navItems.add;
export const registerCommands = commands.add;
export const registerSettingsPages = settingsPages.add;
export const registerWidgets = widgets.add;
export const registerHelpTopics = helpTopics.add;
