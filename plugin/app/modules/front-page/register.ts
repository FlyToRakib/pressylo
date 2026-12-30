import { registerSettingsPages } from '@pressylo/app';
import { __ } from '@wordpress/i18n';
import { Newspaper, Paintbrush } from 'lucide-react';

export function registerFrontPage() {
	registerSettingsPages(
		{
			key: 'appearance',
			label: __( 'Appearance', 'pressylo' ),
			group: 'publication',
			icon: Paintbrush,
			order: 20,
			permission: 'manage_appearance',
			keywords: __(
				'theme style font color dark header front page',
				'pressylo'
			),
			load: () =>
				import(
					/* webpackChunkName: "appearance" */ './appearance-page'
				),
		},
		{
			key: 'sample-newspaper',
			label: __( 'Sample newspaper', 'pressylo' ),
			group: 'content',
			icon: Newspaper,
			order: 90,
			permission: 'manage_settings',
			keywords: __( 'demo example articles import', 'pressylo' ),
			load: () =>
				import(
					/* webpackChunkName: "appearance" */ './sample-newspaper-page'
				),
		}
	);
}
