import {
	registerCommands,
	registerHelpTopics,
	registerNavItems,
	registerRoutes,
	registerSettingsPages,
} from '@pressylo/app';
import { can, isModuleOn } from '@pressylo/data';
import { __ } from '@wordpress/i18n';
import { Sparkles } from 'lucide-react';

export function registerAi() {
	if ( ! isModuleOn( 'ai' ) ) {
		return;
	}
	registerRoutes(
		{
			path: 'assistant',
			permission: 'use_ai',
			load: () =>
				import(
					/* webpackChunkName: "assistant" */ './assistant-screen'
				),
		},
		{
			// Also for changes that an AI app has prepared.
			path: 'changes',
			load: () =>
				import(
					/* webpackChunkName: "assistant" */ './changes-screen'
				),
		}
	);
	registerNavItems( {
		key: 'assistant',
		label: __( 'Assistant', 'pressylo' ),
		icon: Sparkles,
		to: '/assistant',
		group: 'overview',
		order: 90,
		permission: 'use_ai',
		counter: 'changes',
	} );
	if ( can( 'create_articles' ) ) {
		registerCommands( {
			key: 'new-ai-article',
			label: __( 'Article with AI', 'pressylo' ),
			icon: Sparkles,
			to: '/articles?ai=1',
			permission: 'use_ai',
			isNew: true,
		} );
	}
	registerSettingsPages( {
		key: 'ai',
		label: __( 'AI', 'pressylo' ),
		group: 'content',
		icon: Sparkles,
		order: 80,
		permission: 'manage_ai',
		keywords: __(
			'artificial intelligence key model cost limit style automatic assistant',
			'pressylo'
		),
		load: () => import( /* webpackChunkName: "ai" */ './ai-page' ),
	} );
	registerHelpTopics( {
		key: 'ai',
		path: '/assistant',
		load: () => import( /* webpackChunkName: "help" */ './ai-help' ),
	} );
}
