import {
	registerHelpTopics,
	registerNavItems,
	registerRoutes,
} from '@pressylo/app';
import { isModuleOn } from '@pressylo/data';
import { __ } from '@wordpress/i18n';
import { ChartBar } from 'lucide-react';

const PERMISSION = 'manage_polls';

export function registerPolls() {
	if ( ! isModuleOn( 'polls' ) ) {
		return;
	}
	registerRoutes(
		{
			path: 'polls',
			permission: PERMISSION,
			load: () =>
				import( /* webpackChunkName: "polls" */ './polls-screen' ),
		},
		{
			path: 'polls/$id',
			permission: PERMISSION,
			load: () =>
				import( /* webpackChunkName: "polls" */ './poll-screen' ),
		}
	);
	registerNavItems( {
		key: 'polls',
		label: __( 'Polls', 'pressylo' ),
		icon: ChartBar,
		to: '/polls',
		group: 'site',
		order: 60,
		permission: PERMISSION,
	} );
	registerHelpTopics( {
		key: 'polls',
		path: '/polls',
		load: () => import( /* webpackChunkName: "help" */ './polls-help' ),
	} );
}
