import { defineAction, type ListItem } from '@pressylo/data';
import { __ } from '@wordpress/i18n';

export const listMedia = defineAction( 'media_library.list_media', 'GET' );
export const listCollections = defineAction(
	'media_library.list_media_collections',
	'GET'
);
export const getMediaUses = defineAction(
	'media_library.get_media_uses',
	'GET'
);
export const updateMedia = defineAction( 'media_library.update_media', 'POST' );
export const cropMedia = defineAction( 'media_library.crop_media', 'POST' );
export const replaceMedia = defineAction(
	'media_library.replace_media',
	'POST'
);
export const deleteMedia = defineAction( 'media_library.delete_media', 'POST' );

export type MediaFile = ListItem< 'media_library.list_media' >;

export const getMediaTypes = () => [
	{ value: 'image', label: __( 'Pictures', 'pressylo' ) },
	{ value: 'video', label: __( 'Videos', 'pressylo' ) },
	{ value: 'audio', label: __( 'Sound', 'pressylo' ) },
	{ value: 'document', label: __( 'Documents', 'pressylo' ) },
];

export const getLicences = () => [
	{ value: 'own', label: __( 'Our own', 'pressylo' ) },
	{ value: 'agency', label: __( 'From an agency', 'pressylo' ) },
	{ value: 'permission', label: __( 'With permission', 'pressylo' ) },
	{ value: 'press_photo', label: __( 'Press photo', 'pressylo' ) },
	{ value: 'creative_commons', label: __( 'Creative Commons', 'pressylo' ) },
	{ value: 'public_domain', label: __( 'Free for everybody', 'pressylo' ) },
];
