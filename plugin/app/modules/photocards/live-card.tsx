/**
 * The card as it will be, drawn by the server while somebody types.
 */
import { type ActionInput, useAction } from '@pressylo/data';
import { Notice, Skeleton } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { useEffect, useState } from 'react';
import { previewPhotocard } from './photocard-actions';

const PAUSE = 500;

export function LiveCard( {
	input,
}: {
	input: ActionInput< 'photocards.preview_photocard' >;
} ) {
	const wanted = JSON.stringify( input );
	const [ asked, setAsked ] = useState( wanted );
	useEffect( () => {
		const timer = setTimeout( () => setAsked( wanted ), PAUSE );
		return () => clearTimeout( timer );
	}, [ wanted ] );
	const { data, error, isFetching } = useAction(
		previewPhotocard,
		JSON.parse( asked ),
		{ keepsOld: true }
	);
	if ( error ) {
		return <Notice tone="danger">{ error.message }</Notice>;
	}
	if ( ! data ) {
		return <Skeleton lines={ 8 } />;
	}
	return data.problem ? (
		<Notice tone="warning">{ data.problem }</Notice>
	) : (
		<img
			src={ data.image }
			alt={ __( 'The card as it will be', 'pressylo' ) }
			className={ `max-h-[70dvh] max-w-full rounded-md border border-line ${
				isFetching || asked !== wanted ? 'opacity-60' : ''
			}` }
		/>
	);
}
