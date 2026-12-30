import {
	registerCommands,
	registerHelpTopics,
	registerRoutes,
	registerWidgets,
} from '@pressylo/app';
import { can } from '@pressylo/data';
import { __ } from '@wordpress/i18n';
import { Rocket } from 'lucide-react';
import { lazy } from 'react';

export function registerSetup() {
	registerRoutes( {
		path: 'setup',
		permission: 'manage_settings',
		load: () => import( /* webpackChunkName: "setup" */ './setup-screen' ),
	} );
	registerWidgets( {
		key: 'next-steps',
		order: 5,
		permission: 'manage_settings',
		component: lazy(
			() => import( /* webpackChunkName: "home" */ './next-steps-widget' )
		),
	} );
	registerHelpTopics( {
		key: 'setup',
		path: '/setup',
		load: () => import( /* webpackChunkName: "help" */ './setup-help' ),
	} );
	if ( can( 'manage_settings' ) ) {
		registerCommands( {
			key: 'setup',
			label: __( 'Set up your newspaper', 'pressylo' ),
			icon: Rocket,
			to: '/setup',
		} );
	}
}
