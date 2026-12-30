import {
	registerHelpTopics,
	registerNavItems,
	registerRoutes,
	registerSettingsPages,
} from '@pressylo/app';
import { isModuleOn } from '@pressylo/data';
import { __ } from '@wordpress/i18n';
import { BellRing } from 'lucide-react';

const PERMISSION = 'manage_push';

export function registerWebPush() {
	if ( ! isModuleOn( 'web_push' ) ) {
		return;
	}
	registerRoutes( {
		path: 'push',
		permission: PERMISSION,
		load: () =>
			import( /* webpackChunkName: "web-push" */ './push-screen' ),
	} );
	registerNavItems( {
		key: 'push',
		label: __( 'Push messages', 'pressylo' ),
		icon: BellRing,
		to: '/push',
		group: 'audience',
		order: 40,
		permission: PERMISSION,
	} );
	registerSettingsPages( {
		key: 'push',
		label: __( 'Push messages', 'pressylo' ),
		group: 'audience',
		icon: BellRing,
		order: 50,
		permission: 'manage_settings',
		keywords: __( 'phone bell alert notification quiet', 'pressylo' ),
		load: () => import( /* webpackChunkName: "web-push" */ './push-page' ),
	} );
	registerHelpTopics( {
		key: 'push',
		path: '/push',
		load: () => import( /* webpackChunkName: "help" */ './push-help' ),
	} );
}
