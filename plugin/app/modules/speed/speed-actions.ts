import { type ActionOutput, defineAction } from '@pressylo/data';

export const getStatus = defineAction( 'platform.get_cache_status', 'GET' );
export const clearCache = defineAction( 'platform.clear_site_cache', 'POST' );
export const connectCdn = defineAction( 'platform.connect_cdn', 'POST' );
export const disconnectCdn = defineAction( 'platform.disconnect_cdn', 'POST' );
export const testCache = defineAction( 'platform.test_site_cache', 'GET' );

export type Status = ActionOutput< 'platform.get_cache_status' >;
export type Result = ActionOutput< 'platform.test_site_cache' >;
