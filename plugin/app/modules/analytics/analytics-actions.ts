import { type ActionOutput, defineAction } from '@pressylo/data';

export const getNewsroomOverview = defineAction(
	'analytics.get_newsroom_overview',
	'GET'
);
export const getArticleReport = defineAction(
	'analytics.get_article_report',
	'GET'
);
export const listMostRead = defineAction( 'analytics.list_most_read', 'GET' );
export const getProductionReport = defineAction(
	'analytics.get_production_report',
	'GET'
);

export type Overview = ActionOutput< 'analytics.get_newsroom_overview' >;
export type Line = Overview[ 'days' ][ number ];
export type Source = Overview[ 'sources' ][ number ];
export type Production = ActionOutput< 'analytics.get_production_report' >;
