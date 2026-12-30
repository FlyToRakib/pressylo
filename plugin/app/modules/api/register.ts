import {
	registerHelpTopics,
	registerNavItems,
	registerRoutes,
} from '@pressylo/app';
import { isModuleOn } from '@pressylo/data';
import { __ } from '@wordpress/i18n';
import { KeyRound } from 'lucide-react';

const PERMISSION = 'manage_api';

export function registerApi() {
	if ( ! isModuleOn( 'api' ) ) {
		return;
	}
	registerRoutes(
		{
			path: 'api',
			permission: PERMISSION,
			load: () => import( /* webpackChunkName: "api" */ './api-screen' ),
		},
		{
			path: 'api/documentation',
			permission: PERMISSION,
			load: () =>
				import(
					/* webpackChunkName: "api" */ './documentation-screen'
				),
		},
		{
			path: 'api/webhooks/$id',
			permission: PERMISSION,
			load: () =>
				import( /* webpackChunkName: "api" */ './webhook-screen' ),
		}
	);
	registerNavItems( {
		key: 'api',
		label: __( 'API and webhooks', 'pressylo' ),
		icon: KeyRound,
		to: '/api',
		group: 'automation',
		order: 40,
		permission: PERMISSION,
	} );
	registerHelpTopics( {
		key: 'api',
		path: '/api',
		load: () => import( /* webpackChunkName: "help" */ './api-help' ),
	} );
}
