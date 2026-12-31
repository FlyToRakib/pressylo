/**
 * How a post will look, while somebody types.
 */
import { type ActionInput, formatNumber, useAction } from '@pressylo/data';
import { Notice, Skeleton } from '@pressylo/ui';
import { __, sprintf } from '@wordpress/i18n';
import { useEffect, useState } from 'react';
import { previewPost } from './social-actions';

const PAUSE = 500;

export function PostPreview( {
	input,
	limit,
}: {
	input: ActionInput< 'social_publishing.preview_social_post' >;
	/** Most characters. */
	limit: number;
} ) {
	const wanted = JSON.stringify( input );
	const [ asked, setAsked ] = useState( wanted );
	useEffect( () => {
		const timer = setTimeout( () => setAsked( wanted ), PAUSE );
		return () => clearTimeout( timer );
	}, [ wanted ] );
	const { data, error } = useAction( previewPost, JSON.parse( asked ), {
		keepsOld: true,
	} );
	if ( error ) {
		return <Notice tone="danger">{ error.message }</Notice>;
	}
	if ( ! data ) {
		return <Skeleton lines={ 4 } />;
	}
	const title = __( 'Preview', 'pressylo' );
	return (
		<figure aria-label={ title } className="grid gap-2">
			<div className="overflow-hidden rounded-md border border-line bg-card">
				<p className="p-3 wrap-anywhere whitespace-pre-wrap">
					{ data.text }
				</p>
				{ data.image_url && (
					<img
						src={ data.image_url }
						alt=""
						className={
							data.is_link
								? 'aspect-[1.91/1] w-full object-cover'
								: 'max-h-80 w-full bg-sunken object-contain'
						}
					/>
				) }
				{ data.is_link && (
					<div className="grid bg-sunken p-3">
						<span className="text-[13px] text-muted">
							{ data.website }
						</span>
						<span className="font-semibold">{ data.title }</span>
					</div>
				) }
			</div>
			<figcaption className="text-[13px] text-muted">
				{ sprintf(
					/* translators: 1: number of characters, 2: most characters. */
					__(
						'%1$s of %2$s characters. The network may show it a little differently.',
						'pressylo'
					),
					formatNumber( data.letters_count ),
					formatNumber( limit )
				) }
			</figcaption>
		</figure>
	);
}
