import {
	type ActionInput,
	type ActionOutput,
	defineAction,
	type ListItem,
} from '@pressylo/data';

export const listPages = defineAction( 'front_page.list_pages', 'GET' );
export const getSitePage = defineAction( 'front_page.get_page', 'GET' );
export const createPage = defineAction( 'front_page.create_page', 'POST' );
export const updatePage = defineAction( 'front_page.update_page', 'POST' );
export const publishSitePage = defineAction(
	'front_page.publish_page',
	'POST'
);
export const trashPage = defineAction( 'front_page.trash_page', 'POST' );
export const restorePage = defineAction( 'front_page.restore_page', 'POST' );
export const listMenus = defineAction( 'front_page.list_menus', 'GET' );
export const updateMenu = defineAction( 'front_page.update_menu', 'POST' );

export type SitePage = ActionOutput< 'front_page.get_page' >;
export type ListedPage = ListItem< 'front_page.list_pages' >;
export type PageChanges = Omit<
	ActionInput< 'front_page.update_page' >,
	'page_id' | 'version'
>;
export type SiteMenu =
	ActionOutput< 'front_page.list_menus' >[ 'menus' ][ number ];
export type MenuEntry = SiteMenu[ 'items' ][ number ];
