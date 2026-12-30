import { registerNavItems, registerRoutes } from '@pressylo/app';
import { __ } from '@wordpress/i18n';
import { History } from 'lucide-react';

export function registerAuditLog() {
	registerRoutes( {
		path: 'audit-log',
		permission: 'view_audit_log',
		load: () =>
			import( /* webpackChunkName: "audit-log" */ './audit-log-screen' ),
	} );
	registerNavItems( {
		key: 'audit-log',
		label: __( 'Audit log', 'pressylo' ),
		icon: History,
		to: '/audit-log',
		group: 'administration',
		order: 40,
	} );
}
