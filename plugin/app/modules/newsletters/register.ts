import {
	registerHelpTopics,
	registerNavItems,
	registerRoutes,
} from '@pressylo/app';
import { isModuleOn } from '@pressylo/data';
import { __ } from '@wordpress/i18n';
import { Mail, Users } from 'lucide-react';

const PERMISSION = 'manage_newsletters';

export function registerNewsletters() {
	if ( ! isModuleOn( 'newsletters' ) ) {
		return;
	}
	const loadNewsletter = () =>
		import( /* webpackChunkName: "newsletters" */ './newsletter-screen' );
	registerRoutes(
		{
			path: 'newsletters',
			permission: PERMISSION,
			load: () =>
				import(
					/* webpackChunkName: "newsletters" */ './newsletters-screen'
				),
		},
		{
			path: 'newsletters/new',
			permission: PERMISSION,
			load: loadNewsletter,
		},
		{
			path: 'newsletters/$id',
			permission: PERMISSION,
			load: loadNewsletter,
		},
		{
			path: 'newsletters/issues/$id',
			permission: PERMISSION,
			load: () =>
				import(
					/* webpackChunkName: "newsletters" */ './issue-screen'
				),
		},
		{
			path: 'subscribers',
			permission: 'view_subscribers',
			load: () =>
				import(
					/* webpackChunkName: "newsletters" */ './subscribers-screen'
				),
		}
	);
	registerNavItems(
		{
			key: 'newsletters',
			label: __( 'Newsletters', 'pressylo' ),
			icon: Mail,
			to: '/newsletters',
			group: 'audience',
			order: 30,
			permission: PERMISSION,
		},
		{
			key: 'subscribers',
			label: __( 'Subscribers', 'pressylo' ),
			icon: Users,
			to: '/subscribers',
			group: 'audience',
			order: 31,
			permission: 'view_subscribers',
		}
	);
	registerHelpTopics( {
		key: 'newsletters',
		path: '/newsletters',
		load: () =>
			import( /* webpackChunkName: "help" */ './newsletters-help' ),
	} );
}
