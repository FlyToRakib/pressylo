/**
 * What PHP wrote into the page (NewsroomStart).
 */
import type { ActionTypes } from './action-types';

export interface Place {
	version: string;
	newsroom_url: string;
	has_nice_addresses: boolean;
	rest_url: string;
	media_url: string;
	is_secure: boolean;
	locale: string;
	is_rtl: boolean;
	/** "Asia/Dhaka" or "+06:00". */
	timezone: string;
	/** 0 is Sunday. */
	first_day_of_week: number;
	languages: Array< [ locale: string, name: string ] >;
	publication_name: string;
	publication_letter: string;
	/** Empty without a logo. */
	logo_url: string;
	logo_dark_url: string;
	mark_url: string;
}

export interface SignInStart extends Place {
	/** Page that opens afterwards, or empty. */
	return_path: string;
	/** The same, for a page of the website. */
	return_url: string;
	password_length: number;
	website_url: string;
}

export type Preferences =
	ActionTypes[ 'platform.update_own_preferences' ][ 'output' ];
export type Account = ActionTypes[ 'accounts.get_own_account' ][ 'output' ];

export interface AppStart extends Place {
	request_key: string;
	account: Account;
	/** The files run at another address than the live website. */
	is_copy: boolean;
	preferences: Preferences;
	role_labels: Record< string, string >;
	/** Sections that this person may change. */
	settings_sections: Array< { key: string; label: string } >;
	/** Kinds of stories that add-ons have added, name by key. */
	story_formats: Record< string, string >;
	/** Kinds of articles that can be chosen. Empty for all. */
	used_formats: string[];
	/** Modules that are switched on. */
	modules: string[];
	/** Whether large photos are made smaller before they are sent. */
	shrinks_photos?: boolean;
	/** Empty without access to wp-admin. */
	admin_url: string;
	website_url: string;
	sign_out_url: string;
	/** Page that the server made, e.g. "articles/12". */
	page_path: string;
	/** Settings of the block editor, only on the page of an article. */
	editor: Record< string, unknown > | null;
}

declare global {
	interface Window {
		pressyloStart: AppStart | SignInStart;
	}
}

export const getStart = () => window.pressyloStart as AppStart;

/** Whether the person has a right. The server checks everything again. */
export const can = ( permission: string ) =>
	getStart().account.permissions.includes( permission );

/** Whether a module is switched on. */
export const isModuleOn = ( module: string ) =>
	getStart().modules.includes( module );
