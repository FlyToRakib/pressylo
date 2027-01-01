import {
	registerNavItems,
	registerRoutes,
	registerSettingsPages,
	registerWidgets,
} from '@pressylo/app';
import { isModuleOn } from '@pressylo/data';
import { __ } from '@wordpress/i18n';
import { ChartLine } from 'lucide-react';
import { lazy } from 'react';

const PERMISSION = 'view_analytics';

export function registerAnalytics() {
	if ( ! isModuleOn( 'analytics' ) ) {
		return;
	}
	registerRoutes(
		{
			path: 'analytics',
			permission: PERMISSION,
			load: () =>
				import(
					/* webpackChunkName: "analytics" */ './overview-screen'
				),
		},
		{
			path: 'analytics/articles/$id',
			permission: PERMISSION,
			load: () =>
				import(
					/* webpackChunkName: "analytics" */ './article-report-screen'
				),
		},
		{
			path: 'analytics/production',
			permission: PERMISSION,
			load: () =>
				import(
					/* webpackChunkName: "analytics" */ './production-screen'
				),
		}
	);
	registerNavItems( {
		key: 'analytics',
		label: __( 'Readers', 'pressylo' ),
		icon: ChartLine,
		to: '/analytics',
		group: 'overview',
		order: 40,
	} );
	registerWidgets(
		{
			key: 'figures',
			permission: PERMISSION,
			order: 8,
			component: lazy(
				() =>
					import( /* webpackChunkName: "home" */ './figures-widget' )
			),
		},
		{
			key: 'most-read',
			permission: PERMISSION,
			order: 40,
			component: lazy(
				() =>
					import( /* webpackChunkName: "home" */ './readers-widget' )
			),
		}
	);
	registerSettingsPages( {
		key: 'counting',
		label: __( 'Counting of visits', 'pressylo' ),
		group: 'audience',
		icon: ChartLine,
		order: 10,
		permission: 'manage_settings',
		keywords: __(
			'statistics readers privacy cookies views google analytics',
			'pressylo'
		),
		load: () =>
			import( /* webpackChunkName: "analytics" */ './counting-page' ),
	} );
}
