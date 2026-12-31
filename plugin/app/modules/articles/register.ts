import {
	registerCommands,
	registerHelpTopics,
	registerNavItems,
	registerRoutes,
	registerSettingsPages,
	registerWidgets,
} from '@pressylo/app';
import { __ } from '@wordpress/i18n';
import { FilePenLine, Newspaper, PenLine, Shapes, Zap } from 'lucide-react';
import { lazy } from 'react';

const loadDeadlines = () =>
	import( /* webpackChunkName: "home" */ './deadlines-widget' );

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
			path: 'breaking-news',
			permission: 'publish_breaking_news',
			load: () =>
				import(
					/* webpackChunkName: "articles" */ './breaking-news-screen'
				),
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
	registerSettingsPages( {
		key: 'kinds',
		label: __( 'Articles', 'pressylo' ),
		group: 'content',
		icon: Shapes,
		order: 5,
		permission: 'manage_settings',
		keywords: __(
			'format label breaking video opinion style youtube facebook embed',
			'pressylo'
		),
		load: () =>
			import( /* webpackChunkName: "publication" */ './kinds-page' ),
	} );
	registerCommands(
		{
			key: 'new-article',
			label: __( 'Article', 'pressylo' ),
			icon: PenLine,
			to: '/articles?new=1',
			permission: 'create_articles',
			isNew: true,
			shortcut: 'a',
		},
		{
			key: 'new-breaking-news',
			label: __( 'Breaking', 'pressylo' ),
			icon: Zap,
			to: '/breaking-news',
			permission: 'publish_breaking_news',
			isUrgent: true,
		}
	);
	registerWidgets(
		{
			key: 'own-deadlines',
			permission: 'create_articles',
			order: 20,
			isWide: true,
			component: lazy( async () => ( {
				default: ( await loadDeadlines() ).OwnDeadlines,
			} ) ),
		},
		{
			key: 'late-stories',
			permission: 'publish_articles',
			order: 30,
			isWide: true,
			component: lazy( async () => ( {
				default: ( await loadDeadlines() ).LateStories,
			} ) ),
		}
	);
	registerHelpTopics( {
		key: 'articles',
		path: '/articles',
		load: () => import( /* webpackChunkName: "help" */ './articles-help' ),
	} );
}
