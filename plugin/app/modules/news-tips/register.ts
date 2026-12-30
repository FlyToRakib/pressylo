import {
	registerHelpTopics,
	registerNavItems,
	registerRoutes,
} from '@pressylo/app';
import { isModuleOn } from '@pressylo/data';
import { __ } from '@wordpress/i18n';
import { ShieldQuestion } from 'lucide-react';

const PERMISSION = 'view_news_tips';

export function registerNewsTips() {
	if ( ! isModuleOn( 'news_tips' ) ) {
		return;
	}
	registerRoutes(
		{
			path: 'tips',
			permission: PERMISSION,
			load: () =>
				import( /* webpackChunkName: "news-tips" */ './tips-screen' ),
		},
		{
			path: 'tips/$id',
			permission: PERMISSION,
			load: () =>
				import( /* webpackChunkName: "news-tips" */ './tip-screen' ),
		}
	);
	registerNavItems( {
		key: 'tips',
		label: __( 'News tips', 'pressylo' ),
		icon: ShieldQuestion,
		to: '/tips',
		group: 'audience',
		order: 80,
		permission: PERMISSION,
	} );
	registerHelpTopics( {
		key: 'tips',
		path: '/tips',
		load: () => import( /* webpackChunkName: "help" */ './tips-help' ),
	} );
}
