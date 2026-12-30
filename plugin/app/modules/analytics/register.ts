import { registerSettingsPages } from '@pressylo/app';
import { __ } from '@wordpress/i18n';
import { ChartLine } from 'lucide-react';

export function registerAnalytics() {
	registerSettingsPages( {
		key: 'counting',
		label: __( 'Counting of visits', 'pressylo' ),
		group: 'audience',
		icon: ChartLine,
		order: 10,
		permission: 'manage_settings',
		keywords: __( 'statistics readers privacy cookies views', 'pressylo' ),
		load: () =>
			import( /* webpackChunkName: "analytics" */ './counting-page' ),
	} );
}
