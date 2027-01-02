import {
	registerHelpTopics,
	registerNavItems,
	registerRoutes,
	registerSettingsPages,
} from '@pressylo/app';
import { isModuleOn } from '@pressylo/data';
import { __ } from '@wordpress/i18n';
import { Bot, Rss, SearchCheck, Signpost } from 'lucide-react';

export function registerSeo() {
	if ( ! isModuleOn( 'seo' ) ) {
		return;
	}
	registerRoutes(
		{
			path: 'search-health',
			permission: 'edit_seo',
			load: () =>
				import(
					/* webpackChunkName: "seo" */ './search-health-screen'
				),
		},
		{
			path: 'search-health/articles',
			permission: 'edit_seo',
			load: () =>
				import(
					/* webpackChunkName: "seo" */ './search-problems-screen'
				),
		},
		{
			path: 'redirects',
			permission: 'manage_redirects',
			load: () =>
				import( /* webpackChunkName: "seo" */ './redirects-screen' ),
		},
		{
			path: 'redirects/missing',
			permission: 'manage_redirects',
			load: () =>
				import(
					/* webpackChunkName: "seo" */ './missing-addresses-screen'
				),
		}
	);
	registerNavItems(
		{
			key: 'search-health',
			label: __( 'Search health', 'pressylo' ),
			icon: SearchCheck,
			to: '/search-health',
			group: 'site',
			order: 60,
		},
		{
			key: 'redirects',
			label: __( 'Old addresses', 'pressylo' ),
			icon: Signpost,
			to: '/redirects',
			group: 'site',
			order: 70,
		}
	);
	registerSettingsPages(
		{
			key: 'search',
			label: __( 'Search engines', 'pressylo' ),
			group: 'audience',
			icon: SearchCheck,
			order: 20,
			permission: 'manage_search_access',
			keywords: __(
				'google bing news seo sitemap verification index',
				'pressylo'
			),
			load: () => import( /* webpackChunkName: "seo" */ './search-page' ),
		},
		{
			key: 'robots',
			label: __( 'Robots and AI services', 'pressylo' ),
			group: 'audience',
			icon: Bot,
			order: 30,
			permission: 'manage_search_access',
			keywords: __(
				'chatgpt gpt claude training crawler robots.txt llms',
				'pressylo'
			),
			load: () => import( /* webpackChunkName: "seo" */ './robots-page' ),
		},
		{
			key: 'feeds',
			label: __( 'Feeds', 'pressylo' ),
			group: 'audience',
			icon: Rss,
			order: 40,
			permission: 'manage_search_access',
			keywords: __( 'rss partner news app full text', 'pressylo' ),
			load: () => import( /* webpackChunkName: "seo" */ './feeds-page' ),
		}
	);
	registerHelpTopics( {
		key: 'seo',
		path: '/search-health',
		load: () => import( /* webpackChunkName: "help" */ './seo-help' ),
	} );
}
