import {
	registerHelpTopics,
	registerNavItems,
	registerRoutes,
} from '@pressylo/app';
import { isModuleOn } from '@pressylo/data';
import { __ } from '@wordpress/i18n';
import { FileInput } from 'lucide-react';

const PERMISSION = 'manage_imports';

export function registerContentImport() {
	if ( ! isModuleOn( 'content_import' ) ) {
		return;
	}
	registerRoutes(
		{
			path: 'imports',
			permission: PERMISSION,
			load: () =>
				import( /* webpackChunkName: "imports" */ './sources-screen' ),
		},
		{
			path: 'imports/items',
			permission: 'publish_articles',
			load: () =>
				import( /* webpackChunkName: "imports" */ './items-screen' ),
		},
		{
			path: 'imports/$id',
			permission: PERMISSION,
			load: () =>
				import( /* webpackChunkName: "imports" */ './source-screen' ),
		}
	);
	registerNavItems( {
		key: 'imports',
		label: __( 'Content import', 'pressylo' ),
		icon: FileInput,
		to: '/imports',
		group: 'automation',
		order: 30,
		permission: PERMISSION,
	} );
	registerHelpTopics( {
		key: 'imports',
		path: '/imports',
		load: () => import( /* webpackChunkName: "help" */ './import-help' ),
	} );
}
