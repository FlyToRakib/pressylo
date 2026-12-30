import {
	registerHelpTopics,
	registerNavItems,
	registerRoutes,
} from '@pressylo/app';
import { __ } from '@wordpress/i18n';
import { Feather } from 'lucide-react';

export function registerAuthors() {
	registerRoutes( {
		path: 'authors',
		permission: 'manage_authors',
		load: () =>
			import( /* webpackChunkName: "authors" */ './authors-screen' ),
	} );
	registerNavItems( {
		key: 'authors',
		label: __( 'Authors', 'pressylo' ),
		icon: Feather,
		to: '/authors',
		group: 'library',
		order: 40,
	} );
	registerHelpTopics( {
		key: 'authors',
		path: '/authors',
		load: () => import( /* webpackChunkName: "help" */ './authors-help' ),
	} );
}
