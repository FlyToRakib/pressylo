import {
	registerHelpTopics,
	registerNavItems,
	registerWidgets,
	registerRoutes,
} from '@pressylo/app';
import { isModuleOn } from '@pressylo/data';
import { __ } from '@wordpress/i18n';
import {
	CalendarSearch,
	ChartNoAxesColumn,
	ClipboardList,
	GalleryThumbnails,
	Handshake,
	LayoutDashboard,
	LayoutTemplate,
	Megaphone,
	ReceiptText,
} from 'lucide-react';
import { lazy } from 'react';

export function registerAdvertising() {
	if ( ! isModuleOn( 'advertising' ) ) {
		return;
	}
	registerRoutes(
		{
			path: 'ads',
			permission: 'view_own_campaigns',
			load: () =>
				import(
					/* webpackChunkName: "advertising" */ './overview-screen'
				),
		},
		{
			path: 'ads/campaigns',
			permission: 'view_own_campaigns',
			load: () =>
				import(
					/* webpackChunkName: "advertising" */ './campaigns-screen'
				),
		},
		{
			path: 'ads/campaigns/$id',
			permission: 'view_own_campaigns',
			load: () =>
				import(
					/* webpackChunkName: "advertising" */ './campaign-screen'
				),
		},
		{
			path: 'ads/creatives',
			permission: 'view_own_campaigns',
			load: () =>
				import(
					/* webpackChunkName: "advertising" */ './creatives-screen'
				),
		},
		{
			path: 'ads/orders',
			permission: 'view_own_campaigns',
			load: () =>
				import(
					/* webpackChunkName: "advertising" */ './orders-screen'
				),
		},
		{
			path: 'ads/orders/$id',
			permission: 'view_own_campaigns',
			load: () =>
				import(
					/* webpackChunkName: "advertising" */ './order-screen'
				),
		},
		{
			path: 'ads/invoices',
			permission: 'view_own_campaigns',
			load: () =>
				import(
					/* webpackChunkName: "advertising" */ './invoices-screen'
				),
		},
		{
			path: 'ads/invoices/$id',
			permission: 'view_own_campaigns',
			load: () =>
				import(
					/* webpackChunkName: "advertising" */ './invoice-screen'
				),
		},
		{
			path: 'ads/advertisers',
			permission: 'manage_own_orders',
			load: () =>
				import(
					/* webpackChunkName: "advertising" */ './advertisers-screen'
				),
		},
		{
			path: 'ads/availability',
			permission: 'manage_own_orders',
			load: () =>
				import(
					/* webpackChunkName: "advertising" */ './availability-screen'
				),
		},
		{
			path: 'ads/reports',
			permission: 'view_own_campaigns',
			load: () =>
				import(
					/* webpackChunkName: "advertising" */ './reports-screen'
				),
		},
		{
			path: 'ads/slots',
			permission: 'manage_campaigns',
			load: () =>
				import(
					/* webpackChunkName: "advertising" */ './slots-screen'
				),
		},
		{
			path: 'ads/networks',
			permission: 'manage_ad_networks',
			load: () =>
				import(
					/* webpackChunkName: "advertising" */ './networks-page'
				),
		},
		{
			path: 'ads/prices',
			permission: 'manage_ad_slots',
			load: () =>
				import( /* webpackChunkName: "advertising" */ './prices-page' ),
		},
		{
			path: 'ads/rules',
			permission: 'manage_ad_slots',
			load: () =>
				import( /* webpackChunkName: "advertising" */ './rules-page' ),
		}
	);
	registerWidgets( {
		key: 'ad-income',
		permission: 'view_ad_reports',
		order: 50,
		component: lazy(
			() => import( /* webpackChunkName: "home" */ './income-widget' )
		),
	} );
	registerNavItems(
		{
			key: 'ads',
			label: __( 'Overview', 'pressylo' ),
			icon: LayoutDashboard,
			to: '/ads',
			group: 'advertising',
			order: 10,
			permission: 'view_own_campaigns',
		},
		{
			key: 'campaigns',
			label: __( 'Campaigns', 'pressylo' ),
			icon: Megaphone,
			to: '/ads/campaigns',
			group: 'advertising',
			order: 20,
			permission: 'view_own_campaigns',
		},
		{
			key: 'ads-to-approve',
			label: __( 'Ads', 'pressylo' ),
			icon: GalleryThumbnails,
			to: '/ads/creatives',
			group: 'advertising',
			order: 30,
			permission: 'view_own_campaigns',
		},
		{
			key: 'ad-orders',
			label: __( 'Orders', 'pressylo' ),
			icon: ClipboardList,
			to: '/ads/orders',
			group: 'advertising',
			order: 40,
			permission: 'view_own_campaigns',
		},
		{
			key: 'invoices',
			label: __( 'Invoices', 'pressylo' ),
			icon: ReceiptText,
			to: '/ads/invoices',
			group: 'advertising',
			order: 50,
			permission: 'view_own_campaigns',
		},
		{
			key: 'advertisers',
			label: __( 'Advertisers', 'pressylo' ),
			icon: Handshake,
			to: '/ads/advertisers',
			group: 'advertising',
			order: 60,
			permission: 'manage_own_orders',
		},
		{
			key: 'ad-availability',
			label: __( 'Free places', 'pressylo' ),
			icon: CalendarSearch,
			to: '/ads/availability',
			group: 'advertising',
			order: 70,
			permission: 'manage_own_orders',
		},
		{
			key: 'ad-reports',
			label: __( 'Reports', 'pressylo' ),
			icon: ChartNoAxesColumn,
			to: '/ads/reports',
			group: 'advertising',
			order: 80,
			permission: 'view_own_campaigns',
		},
		{
			key: 'ad-slots',
			label: __( 'Places for ads', 'pressylo' ),
			icon: LayoutTemplate,
			to: '/ads/slots',
			alsoFor: [ '/ads/networks', '/ads/prices', '/ads/rules' ],
			group: 'advertising',
			order: 90,
			permission: 'manage_campaigns',
		}
	);
	registerHelpTopics( {
		key: 'advertising',
		path: '/ads',
		load: () => import( /* webpackChunkName: "help" */ './ads-help' ),
	} );
}
