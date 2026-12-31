import {
	registerCommands,
	registerHelpTopics,
	registerNavItems,
	registerRoutes,
	registerWidgets,
} from '@pressylo/app';
import { __ } from '@wordpress/i18n';
import { CalendarDays, ClipboardList, Lightbulb } from 'lucide-react';
import { lazy } from 'react';

export function registerAssignments() {
	registerRoutes(
		{
			path: 'calendar',
			load: () =>
				import(
					/* webpackChunkName: "calendar" */ './calendar-screen'
				),
		},
		{
			path: 'assignments',
			load: () =>
				import(
					/* webpackChunkName: "assignments" */ './assignments-screen'
				),
		},
		{
			path: 'pitches',
			load: () =>
				import(
					/* webpackChunkName: "assignments" */ './pitches-screen'
				),
		}
	);
	registerNavItems(
		{
			key: 'calendar',
			label: __( 'Calendar', 'pressylo' ),
			icon: CalendarDays,
			to: '/calendar',
			group: 'overview',
			order: 30,
		},
		{
			key: 'assignments',
			label: __( 'Assignments', 'pressylo' ),
			icon: ClipboardList,
			to: '/assignments',
			group: 'editorial',
			order: 20,
		},
		{
			key: 'pitches',
			label: __( 'Pitches', 'pressylo' ),
			icon: Lightbulb,
			to: '/pitches',
			group: 'editorial',
			order: 30,
		}
	);
	registerCommands(
		{
			key: 'new-pitch',
			label: __( 'Pitch', 'pressylo' ),
			icon: Lightbulb,
			to: '/pitches?new=1',
			permission: 'submit_pitches',
			isNew: true,
		},
		{
			key: 'new-assignment',
			label: __( 'Assignment', 'pressylo' ),
			icon: ClipboardList,
			to: '/assignments?new=1',
			permission: 'manage_assignments',
			isNew: true,
		}
	);
	registerWidgets( {
		key: 'today',
		permission: 'publish_articles',
		order: 15,
		isWide: true,
		component: lazy(
			() => import( /* webpackChunkName: "home" */ './today-widget' )
		),
	} );
	registerHelpTopics( {
		key: 'assignments',
		path: '/assignments',
		load: () =>
			import( /* webpackChunkName: "help" */ './assignments-help' ),
	} );
}
