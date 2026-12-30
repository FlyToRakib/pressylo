import { registerRoutes } from '@pressylo/app';

export function registerNotifications() {
	registerRoutes( {
		path: 'notifications',
		load: () =>
			import(
				/* webpackChunkName: "notifications" */ './notification-screen'
			),
	} );
}
