import {
	registerNavItems,
	registerRoutes,
	registerSettingsPages,
} from '@pressylo/app';
import { __ } from '@wordpress/i18n';
import {
	Bell,
	Blocks,
	Building2,
	DatabaseZap,
	Languages,
	Link2,
	Mail,
	MailCheck,
	MessageSquareText,
	Palette,
	Settings,
	ShieldCheck,
} from 'lucide-react';

const PERMISSION = 'manage_settings';

export function registerSettings() {
	registerRoutes(
		{
			path: 'settings',
			permission: PERMISSION,
			load: () =>
				import(
					/* webpackChunkName: "settings" */ './settings-index-screen'
				),
		},
		{
			path: 'settings/$page',
			permission: PERMISSION,
			load: () =>
				import(
					/* webpackChunkName: "settings" */ './settings-screen'
				),
		}
	);
	registerNavItems( {
		key: 'settings',
		label: __( 'Settings', 'pressylo' ),
		icon: Settings,
		to: '/settings',
		group: 'administration',
		order: 50,
	} );
	registerSettingsPages(
		{
			key: 'modules',
			label: __( 'Modules', 'pressylo' ),
			group: 'system',
			icon: Blocks,
			order: 5,
			permission: PERMISSION,
			keywords: __( 'switch on off parts features', 'pressylo' ),
			load: () =>
				import( /* webpackChunkName: "settings" */ './modules-page' ),
		},
		{
			key: 'brand',
			label: __( 'Brand', 'pressylo' ),
			group: 'publication',
			icon: Palette,
			order: 10,
			permission: PERMISSION,
			keywords: __(
				'logo icon color name watermark dark sharing picture',
				'pressylo'
			),
			load: () =>
				import( /* webpackChunkName: "brand" */ './brand-page' ),
		},
		{
			key: 'region',
			label: __( 'Language and time', 'pressylo' ),
			group: 'publication',
			icon: Languages,
			order: 20,
			permission: PERMISSION,
			keywords: __( 'time zone date format week', 'pressylo' ),
			load: () =>
				import(
					/* webpackChunkName: "publication" */ './regional-page'
				),
		},
		{
			key: 'publication',
			label: __( 'Imprint and profiles', 'pressylo' ),
			group: 'publication',
			icon: Building2,
			order: 30,
			permission: PERMISSION,
			keywords: __(
				'publisher editor address contact facebook calendar date pages',
				'pressylo'
			),
			load: () =>
				import(
					/* webpackChunkName: "publication" */ './publication-page'
				),
		},
		{
			key: 'addresses',
			label: __( 'Addresses', 'pressylo' ),
			group: 'content',
			icon: Link2,
			order: 10,
			permission: PERMISSION,
			keywords: __( 'permalink url link slug', 'pressylo' ),
			load: () =>
				import(
					/* webpackChunkName: "publication" */ './addresses-page'
				),
		},
		{
			key: 'email',
			label: __( 'Email', 'pressylo' ),
			group: 'messages',
			icon: Mail,
			order: 10,
			permission: PERMISSION,
			keywords: __( 'sender server smtp domain test', 'pressylo' ),
			load: () =>
				import( /* webpackChunkName: "email" */ './email-page' ),
		},
		{
			key: 'email-log',
			label: __( 'Sent emails', 'pressylo' ),
			group: 'messages',
			icon: MailCheck,
			order: 20,
			permission: PERMISSION,
			keywords: __( 'log failed resend', 'pressylo' ),
			load: () =>
				import( /* webpackChunkName: "email" */ './email-log-page' ),
		},
		{
			key: 'message-texts',
			label: __( 'Texts of messages', 'pressylo' ),
			group: 'messages',
			icon: MessageSquareText,
			order: 30,
			permission: PERMISSION,
			keywords: __( 'template email wording language', 'pressylo' ),
			load: () =>
				import(
					/* webpackChunkName: "message-texts" */ './message-texts-page'
				),
		},
		{
			key: 'notifications',
			label: __( 'Notifications', 'pressylo' ),
			group: 'messages',
			icon: Bell,
			order: 40,
			permission: PERMISSION,
			keywords: __( 'quiet hours push summary', 'pressylo' ),
			load: () =>
				import(
					/* webpackChunkName: "email" */ './notifications-page'
				),
		},
		{
			key: 'security',
			label: __( 'Sign-in and security', 'pressylo' ),
			group: 'system',
			icon: ShieldCheck,
			order: 20,
			permission: PERMISSION,
			keywords: __( 'password second step session', 'pressylo' ),
			load: () =>
				import( /* webpackChunkName: "security" */ './security-page' ),
		},
		{
			key: 'data-retention',
			label: __( 'How long data is kept', 'pressylo' ),
			group: 'system',
			icon: DatabaseZap,
			order: 40,
			permission: PERMISSION,
			keywords: __( 'delete privacy days', 'pressylo' ),
			load: () =>
				import(
					/* webpackChunkName: "security" */ './data-retention-page'
				),
		}
	);
}
