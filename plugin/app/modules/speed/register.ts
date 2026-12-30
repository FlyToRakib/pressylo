import {
	registerHelpTopics,
	registerNavItems,
	registerRoutes,
} from '@pressylo/app';
import { __ } from '@wordpress/i18n';
import { Gauge } from 'lucide-react';

export function registerSpeed() {
	registerRoutes( {
		path: 'speed',
		permission: 'manage_cache',
		load: () => import( /* webpackChunkName: "speed" */ './speed-screen' ),
	} );
	registerNavItems( {
		key: 'speed',
		label: __( 'Speed', 'pressylo' ),
		icon: Gauge,
		to: '/speed',
		group: 'administration',
		order: 65,
		permission: 'manage_cache',
	} );
	registerHelpTopics( {
		key: 'speed',
		path: '/speed',
		load: () => import( /* webpackChunkName: "help" */ './speed-help' ),
	} );
}
