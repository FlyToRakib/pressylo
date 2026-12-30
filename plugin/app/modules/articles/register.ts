import {
	registerCommands,
	registerHelpTopics,
	registerNavItems,
	registerRoutes,
} from '@pressylo/app';
import { __ } from '@wordpress/i18n';
import { FilePenLine, Newspaper, PenLine } from 'lucide-react';

export function registerArticles() {
	registerRoutes(
		{
			path: 'articles',
			load: () =>
				import(
					/* webpackChunkName: "articles" */ './articles-screen'
				),
		},
		{
			path: 'articles/$id',
			load: () =>
				import( /* webpackChunkName: "editor" */ './article-screen' ),
		},
		{
			path: 'articles/$id/history',
			load: () =>
				import( /* webpackChunkName: "articles" */ './history-screen' ),
		},
		{
			path: 'corrections',
			load: () =>
				import(
					/* webpackChunkName: "articles" */ './corrections-screen'
				),
		}
	);
	registerNavItems(
		{
			key: 'articles',
			label: __( 'Articles', 'pressylo' ),
			icon: Newspaper,
			to: '/articles',
			group: 'editorial',
			order: 10,
		},
		{
			key: 'corrections',
			label: __( 'Corrections', 'pressylo' ),
			icon: FilePenLine,
			to: '/corrections',
			group: 'editorial',
			order: 40,
		}
	);
	registerCommands( {
		key: 'new-article',
		label: __( 'Article', 'pressylo' ),
		icon: PenLine,
		to: '/articles?new=1',
		permission: 'create_articles',
		isNew: true,
		shortcut: 'a',
	} );
	registerHelpTopics( {
		key: 'articles',
		path: '/articles',
		load: () => import( /* webpackChunkName: "help" */ './articles-help' ),
	} );
}
