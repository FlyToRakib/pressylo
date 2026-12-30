import {
	registerHelpTopics,
	registerNavItems,
	registerRoutes,
	registerSettingsPages,
} from '@pressylo/app';
import { isModuleOn } from '@pressylo/data';
import { __ } from '@wordpress/i18n';
import { UserRound } from 'lucide-react';

const PERMISSION = 'manage_readers';

export function registerReaders() {
	if ( ! isModuleOn( 'readers' ) ) {
		return;
	}
	registerRoutes( {
		path: 'reader-accounts',
		permission: PERMISSION,
		load: () =>
			import( /* webpackChunkName: "readers" */ './readers-screen' ),
	} );
	registerNavItems( {
		key: 'reader-accounts',
		label: __( 'Reader accounts', 'pressylo' ),
		icon: UserRound,
		to: '/reader-accounts',
		group: 'audience',
		order: 10,
		permission: PERMISSION,
	} );
	registerSettingsPages( {
		key: 'readers',
		label: __( 'Reader accounts', 'pressylo' ),
		group: 'audience',
		icon: UserRound,
		order: 40,
		permission: 'manage_settings',
		keywords: __( 'readers accounts comments delete', 'pressylo' ),
		load: () =>
			import( /* webpackChunkName: "readers" */ './readers-page' ),
	} );
	registerHelpTopics( {
		key: 'reader-accounts',
		path: '/reader-accounts',
		load: () => import( /* webpackChunkName: "help" */ './readers-help' ),
	} );
}
