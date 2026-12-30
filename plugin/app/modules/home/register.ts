import { registerNavItems, registerRoutes } from '@pressylo/app';
import { __ } from '@wordpress/i18n';
import { House } from 'lucide-react';

export function registerHome() {
	registerRoutes( {
		path: '/',
		load: () => import( /* webpackChunkName: "home" */ './home-screen' ),
	} );
	registerNavItems( {
		key: 'home',
		label: __( 'Home', 'pressylo' ),
		icon: House,
		to: '/',
		group: 'overview',
		order: 10,
	} );
}
