import { ListPage, UploadButton, useListState } from '@pressylo/app';
import { formatDate, queryClient, runAction, useAction } from '@pressylo/data';
import { Badge } from '@pressylo/ui';
import { __, _x } from '@wordpress/i18n';
import {
	File,
	FileAudio,
	FileVideo,
	Images,
	Pencil,
	Trash2,
} from 'lucide-react';
import { useState } from 'react';
import {
	deleteMedia,
	getLicences,
	getMediaTypes,
	listCollections,
	listMedia,
	type MediaFile,
} from './media-actions';
import { MediaDetails } from './media-details';
import { SeveralMedia } from './several-media';

const ICONS = { video: FileVideo, audio: FileAudio, document: File };

function Thumbnail( { file }: { file: MediaFile } ) {
	const Icon = ICONS[ file.media_type as keyof typeof ICONS ] ?? Images;
	return (
		<span className="grid h-14 w-21 shrink-0 place-items-center overflow-hidden rounded-sm bg-sunken text-muted">
			{ file.preview_url ? (
				<img
					src={ file.preview_url }
					alt=""
					loading="lazy"
					className="size-full object-cover"
					style={ {
						objectPosition: `${ file.focal_x }% ${ file.focal_y }%`,
					} }
				/>
			) : (
				<Icon size={ 22 } aria-hidden />
			) }
		</span>
	);
}

export default function MediaScreen() {
	const [ chosen, setOpened ] = useState< MediaFile | null >( null );
	const { state, change } = useListState();
	const item = Number( state.item ?? 0 );
	const named = useAction(
		listMedia,
		{ filter: { attachment_id: item } },
		{ isEnabled: item > 0 }
	);
	// A message names one file in the address.
	const opened = chosen ?? ( item ? named.data?.items[ 0 ] : null );
	const collections = useAction( listCollections, {} ).data?.items ?? [];
	const licences = getLicences();
	const types = getMediaTypes();
	return (
		<>
			<ListPage
				screen="media"
				title={ __( 'Media', 'pressylo' ) }
				description={ __(
					'Pictures, videos, sound and documents.',
					'pressylo'
				) }
				action={ listMedia }
				searchLabel={ __( 'Search media', 'pressylo' ) }
				filters={ [
					{
						name: 'media_type',
						label: __( 'Kind', 'pressylo' ),
						choices: types,
					},
					{
						name: 'licence',
						label: __( 'Licence', 'pressylo' ),
						choices: licences,
					},
					...( collections.length
						? [
								{
									name: 'collection_id',
									label: __( 'Collection', 'pressylo' ),
									choices: collections.map(
										( { id, name } ) => ( {
											value: String( id ),
											label: name,
										} )
									),
								},
							]
						: [] ),
				] }
				actions={
					<UploadButton
						kind="main"
						isMultiple
						onUploaded={ () =>
							void queryClient.invalidateQueries( {
								queryKey: [ 'media_library' ],
							} )
						}
					/>
				}
				bulk={ {
					getName: ( file ) => file.title || file.file_name,
					refreshes: [ 'media_library' ],
					steps: [
						{
							key: 'edit',
							label: __( 'Change', 'pressylo' ),
							icon: Pencil,
							run: () => Promise.resolve(),
							render: ( files, onDone ) => (
								<SeveralMedia
									files={ files }
									onDone={ onDone }
								/>
							),
						},
						{
							key: 'delete',
							label: __( 'Delete', 'pressylo' ),
							icon: Trash2,
							isDanger: true,
							question: __(
								'Deleted files cannot come back. Files that an article uses stay.',
								'pressylo'
							),
							run: ( { id } ) =>
								runAction( deleteMedia, {
									attachment_ids: [ id ],
								} ),
						},
					],
				} }
				columns={ [
					{
						key: 'title',
						label: __( 'Name', 'pressylo' ),
						isTitle: true,
						render: ( file ) => (
							<button
								type="button"
								onClick={ () => setOpened( file ) }
								className="flex min-h-11 items-center gap-3 text-start font-semibold hover:underline"
							>
								<Thumbnail file={ file } />
								<span className="min-w-0 break-words">
									{ file.title || file.file_name }
								</span>
							</button>
						),
					},
					{
						key: 'credit',
						label: __( 'Credit', 'pressylo' ),
						render: ( { credit, media_type: type } ) =>
							credit ||
							( type === 'image' && (
								<Badge tone="warning">
									{ __( 'Missing', 'pressylo' ) }
								</Badge>
							) ),
					},
					{
						key: 'licence',
						label: __( 'Licence', 'pressylo' ),
						render: ( { licence } ) =>
							licences.find( ( { value } ) => value === licence )
								?.label,
					},
					{
						key: 'uploaded_by',
						label: _x( 'From', 'a person', 'pressylo' ),
						isExtra: true,
						render: ( { uploaded_by_name: name } ) => name,
					},
					{
						key: 'uploaded_at',
						label: __( 'Added', 'pressylo' ),
						sort: 'uploaded',
						render: ( { uploaded_at: moment } ) =>
							formatDate( moment ),
					},
				] }
				empty={ {
					icon: Images,
					title: __( 'No files yet', 'pressylo' ),
					text: __(
						'Upload the first picture. It can also be done while writing.',
						'pressylo'
					),
				} }
			/>
			{ opened && (
				<MediaDetails
					key={ opened.id }
					file={ opened }
					onClose={ () => {
						setOpened( null );
						if ( item ) {
							change( { item: '' } );
						}
					} }
				/>
			) }
		</>
	);
}
