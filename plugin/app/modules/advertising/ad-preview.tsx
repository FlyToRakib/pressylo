/**
 * An ad as readers will see it.
 */
import { __ } from '@wordpress/i18n';
import type { Creative } from './ad-actions';

type Shown = Pick<
	Creative,
	| 'creative_type'
	| 'image_url'
	| 'video_url'
	| 'alt_text'
	| 'headline'
	| 'body'
	| 'network_unit'
	| 'size'
>;

export function AdPreview( { ad }: { ad: Shown } ) {
	const isPlaced = ad.creative_type === 'network';
	return (
		<div className="grid max-w-80 gap-1.5 rounded-md border border-line bg-sunken p-2">
			{ ad.image_url && (
				<img
					src={ ad.image_url }
					alt={ ad.alt_text }
					className="max-h-60 max-w-full justify-self-center object-contain"
				/>
			) }
			{ ad.video_url && (
				<video
					src={ ad.video_url }
					controls
					muted
					preload="metadata"
					aria-label={ ad.headline || __( 'Video', 'pressylo' ) }
					className="max-h-60 w-full"
				/>
			) }
			{ ad.headline && (
				<strong className="break-words">{ ad.headline }</strong>
			) }
			{ ad.body && <span className="break-words">{ ad.body }</span> }
			{ isPlaced && (
				<span className="break-all text-muted">
					{ `${ ad.network_unit } · ${ ad.size }` }
				</span>
			) }
		</div>
	);
}
