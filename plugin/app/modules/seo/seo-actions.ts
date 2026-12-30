import { type ActionOutput, defineAction, type ListItem } from '@pressylo/data';

export const checkArticleSeo = defineAction( 'seo.check_article_seo', 'GET' );
export const repairArticleSeo = defineAction(
	'seo.repair_article_seo',
	'POST'
);
export const getSearchHealth = defineAction( 'seo.get_search_health', 'GET' );
export const listSearchProblems = defineAction(
	'seo.list_search_problems',
	'GET'
);
export const listRedirects = defineAction( 'seo.list_redirects', 'GET' );
export const listMissingAddresses = defineAction(
	'seo.list_missing_addresses',
	'GET'
);
export const createRedirect = defineAction( 'seo.create_redirect', 'POST' );
export const deleteRedirect = defineAction( 'seo.delete_redirect', 'POST' );
export const listRobots = defineAction( 'seo.list_robots', 'GET' );
export const listPartnerFeeds = defineAction( 'seo.list_partner_feeds', 'GET' );
export const createPartnerFeed = defineAction(
	'seo.create_partner_feed',
	'POST'
);
export const deletePartnerFeed = defineAction(
	'seo.delete_partner_feed',
	'POST'
);

export type Redirect = ListItem< 'seo.list_redirects' >;
export type Robot = ActionOutput< 'seo.list_robots' >[ 'robots' ][ number ];
export type PartnerFeed =
	ActionOutput< 'seo.list_partner_feeds' >[ 'feeds' ][ number ];
