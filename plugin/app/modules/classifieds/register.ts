import {
	registerHelpTopics,
	registerNavItems,
	registerRoutes,
} from '@pressylo/app';
import { isModuleOn } from '@pressylo/data';
import { __ } from '@wordpress/i18n';
import { Tag } from 'lucide-react';

const PERMISSION = 'manage_classifieds';

export function registerClassifieds() {
	if ( ! isModuleOn( 'classifieds' ) ) {
		return;
	}
	registerRoutes( {
		path: 'classifieds',
		permission: PERMISSION,
		load: () =>
			import(
				/* webpackChunkName: "classifieds" */ './classifieds-screen'
			),
	} );
	registerNavItems( {
		key: 'classifieds',
		label: __( 'Classifieds', 'pressylo' ),
		icon: Tag,
		to: '/classifieds',
		group: 'advertising',
		order: 75,
		permission: PERMISSION,
	} );
	registerHelpTopics( {
		key: 'classifieds',
		path: '/classifieds',
		load: () =>
			import( /* webpackChunkName: "help" */ './classifieds-help' ),
	} );
}
