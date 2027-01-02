import { registerNavItems, registerRoutes } from '@pressylo/app';
import { isModuleOn } from '@pressylo/data';
import { __ } from '@wordpress/i18n';
import { Layers } from 'lucide-react';

export function registerCoverage() {
	if ( ! isModuleOn( 'coverage' ) ) {
		return;
	}
	registerRoutes(
		{
			path: 'coverage',
			load: () =>
				import(
					/* webpackChunkName: "coverage" */ './coverage-screen'
				),
		},
		{
			path: 'coverage/$id',
			load: () =>
				import( /* webpackChunkName: "coverage" */ './package-screen' ),
		}
	);
	registerNavItems( {
		key: 'coverage',
		label: __( 'Special coverage', 'pressylo' ),
		icon: Layers,
		to: '/coverage',
		group: 'editorial',
		order: 35,
		permission: 'manage_coverage',
	} );
}
