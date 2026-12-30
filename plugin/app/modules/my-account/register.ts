import { registerCommands, registerRoutes } from '@pressylo/app';
import { __ } from '@wordpress/i18n';
import { ShieldCheck } from 'lucide-react';

export function registerMyAccount() {
	registerRoutes(
		{
			path: 'my-account',
			load: () =>
				import(
					/* webpackChunkName: "my-account" */ './my-account-screen'
				),
		},
		{
			path: 'my-account/security',
			load: () =>
				import(
					/* webpackChunkName: "my-account" */ './my-security-screen'
				),
		},
		{
			path: 'my-account/notifications',
			load: () =>
				import(
					/* webpackChunkName: "my-account" */ './my-notifications-screen'
				),
		}
	);
	registerCommands( {
		key: 'my-security',
		label: __( 'Password, second step and devices', 'pressylo' ),
		icon: ShieldCheck,
		to: '/my-account/security',
	} );
}
