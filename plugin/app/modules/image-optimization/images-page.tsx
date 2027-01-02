/**
 * How images are optimized, and the work on those from before.
 */
import { Loaded, SettingsForm } from '@pressylo/app';
import { formatNumber, useAction, useChange } from '@pressylo/data';
import {
	Button,
	Card,
	Notice,
	PageHeader,
	RadioField,
	reloadPage,
	showError,
	Switch,
} from '@pressylo/ui';
import { __, _n, sprintf } from '@wordpress/i18n';
import { getWork, pauseWork, startWork, type Work } from './image-actions';

interface Images {
	is_on_upload: boolean;
	is_shrunk_before: boolean;
	quality: string;
}

/** Often enough to see it move. */
const INTERVAL = 4_000;

const getQualities = () => [
	{
		value: 'smaller',
		label: __( 'Smaller files', 'pressylo' ),
		help: __( 'For readers with slow connections.', 'pressylo' ),
	},
	{
		value: 'balanced',
		label: __( 'Balanced (recommended)', 'pressylo' ),
		help: __( 'Small files, and photos look sharp.', 'pressylo' ),
	},
	{
		value: 'best',
		label: __( 'Best quality', 'pressylo' ),
		help: __( 'For photo journalism. Files are larger.', 'pressylo' ),
	},
];

export default function ImagesPage() {
	return (
		<>
			<PageHeader
				title={ __( 'Image optimization', 'pressylo' ) }
				description={ __(
					'Images get the right sizes as WebP by themselves, so pages open faster. The uploaded image itself stays as it is, and logos keep their format.',
					'pressylo'
				) }
			/>
			<div className="grid gap-4">
				<SettingsForm< Images >
					section="image_optimization"
					// The Newsroom learns only when it opens whether to shrink photos.
					onSaved={ reloadPage }
				>
					{ ( { values, errors, change } ) => (
						<Card title={ __( 'New images', 'pressylo' ) }>
							<div className="grid gap-5">
								<Switch
									isSelected={ values.is_on_upload }
									onChange={ ( isOn ) =>
										change( { is_on_upload: isOn } )
									}
								>
									{ __(
										'Optimize every new image',
										'pressylo'
									) }
								</Switch>
								<Switch
									isSelected={ values.is_shrunk_before }
									onChange={ ( isOn ) =>
										change( { is_shrunk_before: isOn } )
									}
								>
									{ __(
										'Make large JPG photos smaller before the upload (2560 pixels). Uploads are faster, but the full camera file is not kept.',
										'pressylo'
									) }
								</Switch>
								<RadioField
									label={ __( 'Quality', 'pressylo' ) }
									help={ __(
										'It counts for images that are optimized from now on.',
										'pressylo'
									) }
									choices={ getQualities() }
									value={ values.quality }
									error={ errors.quality }
									onChange={ ( quality ) =>
										change( { quality } )
									}
								/>
							</div>
						</Card>
					) }
				</SettingsForm>
				<ExistingImages />
			</div>
		</>
	);
}

function ExistingImages() {
	const work = useAction( getWork, {} );
	const isRunning = work.data?.state === 'running';
	// Only while it runs.
	useAction( getWork, {}, { isEnabled: isRunning, interval: INTERVAL } );
	return (
		<Card title={ __( 'Existing images', 'pressylo' ) }>
			<Loaded questions={ [ work ] }>
				{ () => <WorkState work={ work.data! } /> }
			</Loaded>
		</Card>
	);
}

function WorkState( { work }: { work: Work } ) {
	const start = useChange( startWork );
	const pause = useChange( pauseWork );
	const isRunning = work.state === 'running';
	if ( ! work.is_possible ) {
		return (
			<Notice tone="warning">
				{ __(
					'This server cannot make WebP files. Please ask your hosting company to switch on WebP in PHP (GD or Imagick).',
					'pressylo'
				) }
			</Notice>
		);
	}
	return (
		<div className="grid gap-4">
			<p>
				{ __(
					'Images from before get light files, too, and older articles use them at once. The work runs in the background, one image after the other. The old files stay, because articles can name them, so this needs some more disk space.',
					'pressylo'
				) }
			</p>
			{ work.state !== 'new' && <Numbers work={ work } /> }
			<Button
				kind={ isRunning ? undefined : 'main' }
				className="justify-self-start"
				isDisabled={ ! isRunning && ! work.total_count }
				isPending={ start.isPending || pause.isPending }
				onPress={ () =>
					( isRunning ? pause : start ).mutate(
						{},
						{ onError: showError }
					)
				}
			>
				{ getButtonText( work ) }
			</Button>
		</div>
	);
}

function getButtonText( { state, total_count: total }: Work ) {
	switch ( state ) {
		case 'running':
			return __( 'Pause', 'pressylo' );
		case 'paused':
			return __( 'Go on', 'pressylo' );
		case 'finished':
			return __( 'Check again', 'pressylo' );
		default:
			return total
				? sprintf(
						/* translators: %s: number of images. */
						_n(
							'Start (%s image)',
							'Start (%s images)',
							total,
							'pressylo'
						),
						formatNumber( total )
					)
				: __( 'No images yet', 'pressylo' );
	}
}

function Numbers( { work }: { work: Work } ) {
	// Images can be added or deleted while it runs.
	const total = Math.max( work.total_count, work.checked_count );
	return (
		<div className="grid gap-2">
			{ work.state === 'finished' ? (
				<Notice tone="success">
					{ __( 'All images were checked.', 'pressylo' ) }
				</Notice>
			) : (
				<progress
					value={ work.checked_count }
					max={ Math.max( 1, total ) }
					aria-label={ __( 'Checked images', 'pressylo' ) }
					className="h-2 w-full appearance-none overflow-hidden rounded-full bg-sunken [&::-moz-progress-bar]:bg-accent [&::-webkit-progress-bar]:bg-sunken [&::-webkit-progress-value]:bg-accent"
				/>
			) }
			<p>
				{ sprintf(
					/* translators: 1: number of checked images, 2: number of all images, 3: number of images that were optimized. */
					__(
						'%1$s of %2$s images checked, %3$s optimized.',
						'pressylo'
					),
					formatNumber( work.checked_count ),
					formatNumber( total ),
					formatNumber( work.optimized_count )
				) }
			</p>
			{ work.skipped_count > 0 && (
				<p className="text-muted">
					{ sprintf(
						/* translators: %s: number of images. */
						_n(
							'%s image stays as it was: its file is missing, broken or too large for this server, or another image has the same name.',
							'%s images stay as they were: their files are missing, broken or too large for this server, or other images have the same names.',
							work.skipped_count,
							'pressylo'
						),
						formatNumber( work.skipped_count )
					) }
				</p>
			) }
		</div>
	);
}
