/**
 * Puts files into the media library, one after the other.
 */
import { uploadFile, type UploadedFile } from '@pressylo/data';
import { FileButton, showError } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { useState } from 'react';
import type { MediaType } from './media-choice';

const ACCEPTED: Record< MediaType, string > = {
	image: 'image/jpeg,image/png,image/webp,image/avif,image/gif',
	video: 'video/*',
	audio: 'audio/*',
	document: '.pdf,.doc,.docx,.xls,.xlsx,.csv,.txt',
};

export function UploadButton( {
	type,
	isMultiple = false,
	kind = 'normal',
	label = __( 'Upload', 'pressylo' ),
	onUploaded,
}: {
	type?: MediaType | undefined;
	isMultiple?: boolean;
	kind?: 'main' | 'normal';
	label?: string;
	/** Called when all are there. */
	onUploaded: ( files: UploadedFile[] ) => void;
} ) {
	const [ isPending, setPending ] = useState( false );
	const upload = async ( files: File[] ) => {
		setPending( true );
		const done: UploadedFile[] = [];
		for ( const file of files ) {
			try {
				done.push( await uploadFile( file ) );
			} catch ( error ) {
				showError( error );
			}
		}
		setPending( false );
		if ( done.length ) {
			onUploaded( done );
		}
	};
	return (
		<FileButton
			kind={ kind }
			accept={
				type ? ACCEPTED[ type ] : Object.values( ACCEPTED ).join( ',' )
			}
			isMultiple={ isMultiple }
			isPending={ isPending }
			onChoose={ ( _, files ) => void upload( files ) }
		>
			{ label }
		</FileButton>
	);
}
