import {
	registerHelpTopics,
	registerNavItems,
	registerRoutes,
	registerSettingsPages,
} from '@pressylo/app';
import { isModuleOn } from '@pressylo/data';
import { __ } from '@wordpress/i18n';
import { Images } from 'lucide-react';

export function registerPhotocards() {
	if ( ! isModuleOn( 'photocards' ) ) {
		return;
	}
	registerRoutes(
		{
			path: 'photocards',
			permission: 'create_photocards',
			load: () =>
				import(
					/* webpackChunkName: "photocards" */ './photocards-screen'
				),
		},
		{
			path: 'photocards/templates',
			permission: 'manage_photocard_templates',
			load: () =>
				import(
					/* webpackChunkName: "photocards" */ './templates-screen'
				),
		},
		{
			path: 'photocards/$id',
			permission: 'create_photocards',
			load: () =>
				import(
					/* webpackChunkName: "photocards" */ './photocard-screen'
				),
		}
	);
	registerNavItems( {
		key: 'photocards',
		label: __( 'Photocards', 'pressylo' ),
		icon: Images,
		to: '/photocards',
		group: 'audience',
		order: 40,
	} );
	registerSettingsPages( {
		key: 'photocards',
		label: __( 'Photocards', 'pressylo' ),
		group: 'content',
		icon: Images,
		order: 60,
		permission: 'manage_photocard_templates',
		keywords: __( 'picture card social share image size', 'pressylo' ),
		load: () =>
			import( /* webpackChunkName: "photocards" */ './photocards-page' ),
	} );
	registerHelpTopics( {
		key: 'photocards',
		path: '/photocards',
		load: () =>
			import( /* webpackChunkName: "help" */ './photocards-help' ),
	} );
}
