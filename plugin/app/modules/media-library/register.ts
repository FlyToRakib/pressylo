import {
	registerHelpTopics,
	registerNavItems,
	registerRoutes,
} from '@pressylo/app';
import { __ } from '@wordpress/i18n';
import { Images } from 'lucide-react';

export function registerMediaLibrary() {
	registerRoutes( {
		path: 'media',
		permission: 'upload_media',
		load: () => import( /* webpackChunkName: "media" */ './media-screen' ),
	} );
	registerNavItems( {
		key: 'media',
		label: __( 'Media', 'pressylo' ),
		icon: Images,
		to: '/media',
		group: 'library',
		order: 10,
	} );
	registerHelpTopics( {
		key: 'media',
		path: '/media',
		load: () => import( /* webpackChunkName: "help" */ './media-help' ),
	} );
}
