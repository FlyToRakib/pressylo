import {
	registerHelpTopics,
	registerNavItems,
	registerRoutes,
} from '@pressylo/app';
import { isModuleOn } from '@pressylo/data';
import { __ } from '@wordpress/i18n';
import { BookOpen } from 'lucide-react';

export function registerEpaper() {
	if ( ! isModuleOn( 'epaper' ) ) {
		return;
	}
	registerRoutes(
		{
			path: 'epaper',
			permission: 'manage_epaper',
			load: () =>
				import( /* webpackChunkName: "epaper" */ './epaper-screen' ),
		},
		{
			path: 'epaper/$id',
			permission: 'manage_epaper',
			load: () =>
				import( /* webpackChunkName: "epaper" */ './edition-screen' ),
		}
	);
	registerNavItems( {
		key: 'epaper',
		label: __( 'E-paper', 'pressylo' ),
		icon: BookOpen,
		to: '/epaper',
		group: 'site',
		order: 60,
		permission: 'manage_epaper',
	} );
	registerHelpTopics( {
		key: 'epaper',
		path: '/epaper',
		load: () => import( /* webpackChunkName: "help" */ './epaper-help' ),
	} );
}
