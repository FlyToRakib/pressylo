import { registerHelpTopics, registerRoutes } from '@pressylo/app';

export function registerHelp() {
	registerRoutes( {
		path: 'help',
		load: () => import( /* webpackChunkName: "help" */ './help-screen' ),
	} );
	registerHelpTopics( {
		key: 'first-steps',
		path: '/',
		load: () => import( /* webpackChunkName: "help" */ './first-steps' ),
	} );
}
