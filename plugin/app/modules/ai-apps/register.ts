import {
	registerCommands,
	registerHelpTopics,
	registerRoutes,
} from '@pressylo/app';
import { isModuleOn } from '@pressylo/data';
import { __ } from '@wordpress/i18n';
import { PlugZap } from 'lucide-react';

const PERMISSION = 'connect_ai_apps';

export function registerAiApps() {
	if ( ! isModuleOn( 'mcp' ) ) {
		return;
	}
	registerRoutes(
		{
			path: 'connect-app/$id',
			permission: PERMISSION,
			load: () =>
				import(
					/* webpackChunkName: "ai-apps" */ './connect-app-screen'
				),
		},
		{
			path: 'my-account/ai-apps',
			permission: PERMISSION,
			load: () =>
				import( /* webpackChunkName: "ai-apps" */ './my-apps-screen' ),
		}
	);
	registerCommands( {
		key: 'my-ai-apps',
		label: __( 'My AI apps', 'pressylo' ),
		icon: PlugZap,
		to: '/my-account/ai-apps',
		permission: PERMISSION,
	} );
	registerHelpTopics( {
		key: 'ai-apps',
		path: '/my-account/ai-apps',
		load: () => import( /* webpackChunkName: "help" */ './ai-apps-help' ),
	} );
}
