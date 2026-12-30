import {
	registerHelpTopics,
	registerNavItems,
	registerRoutes,
	registerSettingsPages,
} from '@pressylo/app';
import { isModuleOn } from '@pressylo/data';
import { __ } from '@wordpress/i18n';
import { MessageCircle } from 'lucide-react';

const PERMISSION = 'moderate_comments';

export function registerComments() {
	if ( ! isModuleOn( 'comments' ) ) {
		return;
	}
	registerRoutes( {
		path: 'comments',
		permission: PERMISSION,
		load: () =>
			import( /* webpackChunkName: "comments" */ './comments-screen' ),
	} );
	registerNavItems( {
		key: 'comments',
		label: __( 'Comments', 'pressylo' ),
		icon: MessageCircle,
		to: '/comments',
		group: 'audience',
		order: 20,
		permission: PERMISSION,
	} );
	registerSettingsPages( {
		key: 'comments',
		label: __( 'Comments', 'pressylo' ),
		group: 'audience',
		icon: MessageCircle,
		order: 50,
		permission: 'manage_settings',
		keywords: __(
			'comments block words approve spam close days',
			'pressylo'
		),
		load: () =>
			import( /* webpackChunkName: "comments" */ './comments-page' ),
	} );
	registerHelpTopics( {
		key: 'comments',
		path: '/comments',
		load: () => import( /* webpackChunkName: "help" */ './comments-help' ),
	} );
}
