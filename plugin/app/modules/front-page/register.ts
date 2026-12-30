import {
	registerHelpTopics,
	registerNavItems,
	registerRoutes,
	registerSettingsPages,
} from '@pressylo/app';
import { __ } from '@wordpress/i18n';
import {
	FileText,
	LayoutTemplate,
	Megaphone,
	MenuIcon,
	Newspaper,
	Paintbrush,
} from 'lucide-react';

export function registerFrontPage() {
	registerRoutes(
		...[ 'front-page', 'front-page/sections/$id' ].map( ( path ) => ( {
			path,
			load: () =>
				import( /* webpackChunkName: "planner" */ './planner-screen' ),
		} ) ),
		{
			path: 'breaking',
			load: () =>
				import( /* webpackChunkName: "planner" */ './breaking-screen' ),
		},
		{
			path: 'pages',
			load: () =>
				import( /* webpackChunkName: "pages" */ './pages-screen' ),
		},
		{
			path: 'pages/$id',
			load: () =>
				import( /* webpackChunkName: "page-editor" */ './page-screen' ),
		},
		{
			path: 'menus',
			load: () =>
				import( /* webpackChunkName: "pages" */ './menus-screen' ),
		}
	);
	registerNavItems(
		{
			key: 'front-page',
			label: __( 'Front page', 'pressylo' ),
			icon: LayoutTemplate,
			to: '/front-page',
			group: 'site',
			order: 10,
			permission: 'manage_front_page',
		},
		{
			key: 'breaking',
			label: __( 'Breaking bar', 'pressylo' ),
			icon: Megaphone,
			to: '/breaking',
			group: 'site',
			order: 20,
			permission: 'manage_breaking_bar',
		},
		{
			key: 'pages',
			label: __( 'Pages', 'pressylo' ),
			icon: FileText,
			to: '/pages',
			group: 'site',
			order: 30,
			permission: 'manage_pages',
		},
		{
			key: 'menus',
			label: __( 'Menus', 'pressylo' ),
			icon: MenuIcon,
			to: '/menus',
			group: 'site',
			order: 40,
			permission: 'manage_menus',
		}
	);
	registerHelpTopics( {
		key: 'front-page',
		path: '/front-page',
		load: () =>
			import( /* webpackChunkName: "help" */ './front-page-help' ),
	} );
	registerSettingsPages(
		{
			key: 'appearance',
			label: __( 'Appearance', 'pressylo' ),
			group: 'publication',
			icon: Paintbrush,
			order: 20,
			permission: 'manage_appearance',
			keywords: __(
				'theme style font color dark header front page',
				'pressylo'
			),
			load: () =>
				import(
					/* webpackChunkName: "appearance" */ './appearance-page'
				),
		},
		{
			key: 'sample-newspaper',
			label: __( 'Sample newspaper', 'pressylo' ),
			group: 'content',
			icon: Newspaper,
			order: 90,
			permission: 'manage_settings',
			keywords: __( 'demo example articles import', 'pressylo' ),
			load: () =>
				import(
					/* webpackChunkName: "appearance" */ './sample-newspaper-page'
				),
		}
	);
}
