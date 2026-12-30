import { type ActionOutput, defineAction } from '@pressylo/data';

export const getAppRequest = defineAction( 'mcp.get_app_request', 'GET' );
export const allowApp = defineAction( 'mcp.allow_app', 'POST' );
export const listConnections = defineAction(
	'mcp.list_mcp_connections',
	'GET'
);
export const endConnection = defineAction( 'mcp.end_mcp_connection', 'POST' );

export type AppRequest = ActionOutput< 'mcp.get_app_request' >;
export type Connection =
	ActionOutput< 'mcp.list_mcp_connections' >[ 'connections' ][ number ];
