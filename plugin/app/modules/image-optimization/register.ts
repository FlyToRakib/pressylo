import { registerHelpTopics, registerSettingsPages } from '@pressylo/app';
import { getStart, isModuleOn, prepareUploads } from '@pressylo/data';
import { __ } from '@wordpress/i18n';
import { ImageDown } from 'lucide-react';

/**
 * Makes a large photo smaller before it is sent. The code is loaded with the
 * first file, and without it the file is sent as it is.
 *
 * @param file What the person has chosen.
 */
async function prepareFile( file: File ) {
	try {
		const { shrinkPhoto } = await import(
			/* webpackChunkName: "shrink-photo" */ './shrink-photo'
		);
		return await shrinkPhoto( file );
	} catch {
		return file;
	}
}

export function registerImageOptimization() {
	if ( ! isModuleOn( 'image_optimization' ) ) {
		return;
	}
	if ( getStart().shrinks_photos ) {
		prepareUploads( prepareFile );
	}
	registerSettingsPages( {
		key: 'images',
		label: __( 'Image optimization', 'pressylo' ),
		group: 'content',
		icon: ImageDown,
		order: 55,
		permission: 'manage_settings',
		keywords: __(
			'picture photo webp jpg png compress size quality speed',
			'pressylo'
		),
		load: () =>
			import(
				/* webpackChunkName: "image-optimization" */ './images-page'
			),
	} );
	registerHelpTopics( {
		key: 'images',
		path: '/settings/images',
		load: () => import( /* webpackChunkName: "help" */ './images-help' ),
	} );
}
