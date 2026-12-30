import {
	registerNavItems,
	registerRoutes,
	registerWidgets,
} from '@pressylo/app';
import { __ } from '@wordpress/i18n';
import { HeartPulse } from 'lucide-react';
import { lazy } from 'react';

export function registerHealth() {
	registerRoutes( {
		path: 'health',
		permission: 'view_health',
		load: () =>
			import( /* webpackChunkName: "health" */ './health-screen' ),
	} );
	registerNavItems( {
		key: 'health',
		label: __( 'Health', 'pressylo' ),
		icon: HeartPulse,
		to: '/health',
		group: 'administration',
		order: 70,
	} );
	registerWidgets( {
		key: 'health',
		permission: 'view_health',
		order: 90,
		component: lazy(
			() => import( /* webpackChunkName: "home" */ './health-widget' )
		),
	} );
}
