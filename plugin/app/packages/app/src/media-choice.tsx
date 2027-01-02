/**
 * A field that holds one file of the media library.
 */
import type { ListItem } from '@pressylo/data';
import { Button, FieldLabel, joinClasses, loadLater } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { Images } from 'lucide-react';
import { useState } from 'react';

export type MediaItem = ListItem< 'media_library.list_media' >;
export type MediaType = 'image' | 'video' | 'audio' | 'document';

export const MediaDialog = loadLater(
	async () =>
		(
			await import(
				/* webpackChunkName: "media-dialog" */ './media-dialog'
			)
		).default
);

export function MediaField( {
	label,
	type = 'image',
	url,
	name,
	error,
	isForDark = false,
	onChange,
}: {
	label: string;
	type?: MediaType;
	/** Picture of the chosen file, empty for none. */
	url: string;
	/** For a file that is no picture. */
	name?: string;
	error?: string | undefined;
	/** A light logo, which nobody could see on a light ground. */
	isForDark?: boolean;
	/** Null when it was removed. */
	onChange: ( item: MediaItem | null ) => void;
} ) {
	const [ isOpen, setOpen ] = useState( false );
	const hasFile = Boolean( url || name );
	return (
		<div role="group" aria-label={ label } className="grid gap-1">
			<FieldLabel>{ label }</FieldLabel>
			{ url && (
				<img
					src={ url }
					alt=""
					className={ joinClasses(
						'aspect-[3/2] w-full max-w-80 rounded-md object-contain',
						isForDark ? 'bg-[#15171c]' : 'bg-sunken'
					) }
				/>
			) }
			{ ! url && name && (
				<p className="font-semibold break-words">{ name }</p>
			) }
			<div className="flex flex-wrap gap-2">
				<Button icon={ Images } onPress={ () => setOpen( true ) }>
					{ hasFile
						? __( 'Choose another', 'pressylo' )
						: __( 'Choose', 'pressylo' ) }
				</Button>
				{ hasFile && (
					<Button kind="quiet" onPress={ () => onChange( null ) }>
						{ __( 'Remove', 'pressylo' ) }
					</Button>
				) }
			</div>
			{ error && (
				<p className="text-[13px] font-medium text-danger">{ error }</p>
			) }
			{ isOpen && (
				<MediaDialog
					title={ label }
					type={ type }
					onClose={ () => setOpen( false ) }
					onChoose={ ( [ item ] ) => {
						setOpen( false );
						onChange( item ?? null );
					} }
				/>
			) }
		</div>
	);
}
