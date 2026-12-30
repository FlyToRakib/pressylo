import {
	registerHelpTopics,
	registerNavItems,
	registerRoutes,
	registerSettingsPages,
} from '@pressylo/app';
import { isModuleOn } from '@pressylo/data';
import { __ } from '@wordpress/i18n';
import { Share2 } from 'lucide-react';

export function registerSocialPublishing() {
	if ( ! isModuleOn( 'social_publishing' ) ) {
		return;
	}
	registerRoutes( {
		path: 'social',
		permission: 'publish_social',
		load: () =>
			import( /* webpackChunkName: "social" */ './social-screen' ),
	} );
	registerNavItems( {
		key: 'social',
		label: __( 'Social networks', 'pressylo' ),
		icon: Share2,
		to: '/social',
		group: 'audience',
		order: 50,
	} );
	registerSettingsPages( {
		key: 'social',
		label: __( 'Social networks', 'pressylo' ),
		group: 'audience',
		icon: Share2,
		order: 60,
		permission: 'manage_settings',
		keywords: __(
			'facebook x twitter telegram linkedin account token post',
			'pressylo'
		),
		load: () => import( /* webpackChunkName: "social" */ './social-page' ),
	} );
	registerHelpTopics( {
		key: 'social',
		path: '/social',
		load: () => import( /* webpackChunkName: "help" */ './social-help' ),
	} );
}
