import {
	registerCommands,
	registerHelpTopics,
	registerNavItems,
	registerRoutes,
} from '@pressylo/app';
import { __ } from '@wordpress/i18n';
import { UserPlus, UsersRound } from 'lucide-react';

const PERMISSION = 'manage_people';

export function registerPeople() {
	registerRoutes(
		{
			path: 'people',
			permission: PERMISSION,
			load: () =>
				import( /* webpackChunkName: "people" */ './people-screen' ),
		},
		{
			path: 'people/$id',
			permission: PERMISSION,
			load: () =>
				import( /* webpackChunkName: "people" */ './person-screen' ),
		}
	);
	registerNavItems( {
		key: 'people',
		label: __( 'People', 'pressylo' ),
		icon: UsersRound,
		to: '/people',
		group: 'administration',
		order: 10,
	} );
	registerCommands( {
		key: 'new-person',
		label: __( 'Person', 'pressylo' ),
		icon: UserPlus,
		to: '/people?new=1',
		isNew: true,
		shortcut: 'p',
	} );
	registerHelpTopics( {
		key: 'people',
		path: '/people',
		load: () => import( /* webpackChunkName: "help" */ './people-help' ),
	} );
}
