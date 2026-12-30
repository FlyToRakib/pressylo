import {
	registerHelpTopics,
	registerNavItems,
	registerRoutes,
} from '@pressylo/app';
import { __ } from '@wordpress/i18n';
import { Radio } from 'lucide-react';

export function registerLiveBlogs() {
	registerRoutes(
		{
			path: 'live-blogs',
			load: () =>
				import(
					/* webpackChunkName: "live-blogs" */ './live-blogs-screen'
				),
		},
		{
			path: 'live-blogs/$id',
			load: () =>
				import(
					/* webpackChunkName: "live-blogs" */ './live-blog-screen'
				),
		}
	);
	registerNavItems( {
		key: 'live-blogs',
		label: __( 'Live blogs', 'pressylo' ),
		icon: Radio,
		to: '/live-blogs',
		group: 'editorial',
		order: 15,
		permission: 'manage_live_blogs',
	} );
	registerHelpTopics( {
		key: 'live-blogs',
		path: '/live-blogs',
		load: () =>
			import( /* webpackChunkName: "help" */ './live-blogs-help' ),
	} );
}
