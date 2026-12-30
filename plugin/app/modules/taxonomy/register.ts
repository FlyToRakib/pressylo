import {
	registerHelpTopics,
	registerNavItems,
	registerRoutes,
} from '@pressylo/app';
import { __ } from '@wordpress/i18n';
import { FolderTree, LayoutPanelLeft, Tags } from 'lucide-react';

export function registerTaxonomy() {
	registerRoutes(
		{
			path: 'sections',
			permission: 'manage_sections',
			load: () =>
				import(
					/* webpackChunkName: "taxonomy" */ './sections-screen'
				),
		},
		{
			path: 'topics',
			permission: 'manage_topics',
			load: () =>
				import( /* webpackChunkName: "taxonomy" */ './topics-screen' ),
		},
		{
			path: 'desks',
			permission: 'manage_desks',
			load: () =>
				import( /* webpackChunkName: "taxonomy" */ './desks-screen' ),
		}
	);
	registerNavItems(
		{
			key: 'sections',
			label: __( 'Sections', 'pressylo' ),
			icon: FolderTree,
			to: '/sections',
			group: 'library',
			order: 20,
		},
		{
			key: 'topics',
			label: __( 'Topics', 'pressylo' ),
			icon: Tags,
			to: '/topics',
			group: 'library',
			order: 30,
		},
		{
			key: 'desks',
			label: __( 'Desks', 'pressylo' ),
			icon: LayoutPanelLeft,
			to: '/desks',
			group: 'administration',
			order: 15,
		}
	);
	registerHelpTopics( {
		key: 'taxonomy',
		path: '/sections',
		load: () => import( /* webpackChunkName: "help" */ './taxonomy-help' ),
	} );
}
