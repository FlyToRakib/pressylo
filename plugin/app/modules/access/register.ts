import {
	registerHelpTopics,
	registerNavItems,
	registerRoutes,
} from '@pressylo/app';
import { __ } from '@wordpress/i18n';
import { KeyRound } from 'lucide-react';

export function registerAccess() {
	registerRoutes( {
		path: 'roles',
		permission: 'manage_people',
		load: () => import( /* webpackChunkName: "people" */ './roles-screen' ),
	} );
	registerNavItems( {
		key: 'roles',
		label: __( 'Roles', 'pressylo' ),
		icon: KeyRound,
		to: '/roles',
		group: 'administration',
		order: 20,
	} );
	registerHelpTopics( {
		key: 'roles',
		path: '/roles',
		load: () => import( /* webpackChunkName: "help" */ './roles-help' ),
	} );
}
