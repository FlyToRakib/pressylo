import {
	registerHelpTopics,
	registerNavItems,
	registerRoutes,
} from '@pressylo/app';
import { __ } from '@wordpress/i18n';
import { Workflow } from 'lucide-react';

const PERMISSION = 'manage_automations';

export function registerAutomations() {
	const loadEditor = () =>
		import( /* webpackChunkName: "automations" */ './automation-screen' );
	registerRoutes(
		{
			path: 'automations',
			permission: PERMISSION,
			load: () =>
				import(
					/* webpackChunkName: "automations" */ './automations-screen'
				),
		},
		{
			path: 'automations/runs',
			permission: PERMISSION,
			load: () =>
				import( /* webpackChunkName: "automations" */ './runs-screen' ),
		},
		{ path: 'automations/new', permission: PERMISSION, load: loadEditor },
		{ path: 'automations/$id', permission: PERMISSION, load: loadEditor }
	);
	registerNavItems( {
		key: 'automations',
		label: __( 'Automations', 'pressylo' ),
		icon: Workflow,
		to: '/automations',
		group: 'automation',
		order: 10,
		permission: PERMISSION,
	} );
	registerHelpTopics( {
		key: 'automations',
		path: '/automations',
		load: () =>
			import( /* webpackChunkName: "help" */ './automations-help' ),
	} );
}
