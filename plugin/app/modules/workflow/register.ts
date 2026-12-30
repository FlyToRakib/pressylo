import {
	registerHelpTopics,
	registerNavItems,
	registerRoutes,
	registerSettingsPages,
	registerWidgets,
} from '@pressylo/app';
import { __ } from '@wordpress/i18n';
import { Inbox, Waypoints } from 'lucide-react';
import { lazy } from 'react';

export function registerWorkflow() {
	registerRoutes(
		{
			path: 'inbox',
			load: () =>
				import( /* webpackChunkName: "workflow" */ './inbox-screen' ),
		},
		{
			path: 'articles/board',
			load: () =>
				import( /* webpackChunkName: "workflow" */ './board-screen' ),
		},
		{
			path: 'articles/$id/changes/$edit',
			load: () =>
				import(
					/* webpackChunkName: "workflow" */ './pending-edit-screen'
				),
		}
	);
	registerNavItems( {
		key: 'inbox',
		label: __( 'Inbox', 'pressylo' ),
		icon: Inbox,
		to: '/inbox',
		group: 'overview',
		order: 20,
		counter: 'inbox',
	} );
	registerWidgets( {
		key: 'inbox',
		order: 10,
		isWide: true,
		component: lazy(
			() => import( /* webpackChunkName: "home" */ './inbox-widget' )
		),
	} );
	registerSettingsPages( {
		key: 'workflow',
		label: __( 'Workflow', 'pressylo' ),
		group: 'content',
		icon: Waypoints,
		order: 10,
		permission: 'manage_workflows',
		keywords: __( 'approval stages checklist review', 'pressylo' ),
		load: () =>
			import( /* webpackChunkName: "workflow" */ './workflow-page' ),
	} );
	registerHelpTopics( {
		key: 'workflow',
		path: '/inbox',
		load: () => import( /* webpackChunkName: "help" */ './workflow-help' ),
	} );
}
