/**
 * Chooses a file from the media library, or adds a new one.
 */
import {
	defineAction,
	formatDate,
	queryClient,
	useListAction,
} from '@pressylo/data';
import {
	ActionRow,
	Button,
	Dialog,
	EmptyState,
	ErrorState,
	joinClasses,
	SearchField,
	Skeleton,
} from '@pressylo/ui';
import { __, sprintf } from '@wordpress/i18n';
import { File, FileAudio, FileVideo, Images } from 'lucide-react';
import { useEffect, useState } from 'react';
import type { MediaItem, MediaType } from './media-choice';
import { UploadButton } from './upload-button';

const listMedia = defineAction( 'media_library.list_media', 'GET' );
const ICONS = { video: FileVideo, audio: FileAudio, document: File };

/** A logo, of which a tile would show only some letters. */
const isVeryWide = ( { width, height }: MediaItem ) => width > height * 2.5;

/** What a file looks like in a list. */
export function MediaPreview( { item }: { item: MediaItem } ) {
	const Icon = ICONS[ item.media_type as keyof typeof ICONS ] ?? Images;
	return item.preview_url ? (
		<img
			src={ item.preview_url }
			alt=""
			loading="lazy"
			className={ joinClasses(
				'size-full',
				isVeryWide( item ) ? 'object-contain p-1' : 'object-cover'
			) }
			style={ {
				objectPosition: `${ item.focal_x }% ${ item.focal_y }%`,
			} }
		/>
	) : (
		<span className="grid size-full place-content-center justify-items-center gap-1 p-2 text-muted">
			<Icon size={ 26 } aria-hidden />
		</span>
	);
}

export default function MediaDialog( {
	title,
	type,
	isMultiple = false,
	onChoose,
	onClose,
}: {
	title: string;
	type: MediaType | undefined;
	isMultiple?: boolean;
	onChoose: ( items: MediaItem[] ) => void;
	onClose: () => void;
} ) {
	const [ text, setText ] = useState( '' );
	const [ search, setSearch ] = useState( '' );
	const [ chosen, setChosen ] = useState< MediaItem[] >( [] );
	useEffect( () => {
		const timer = setTimeout( () => setSearch( text.trim() ), 300 );
		return () => clearTimeout( timer );
	}, [ text ] );
	const list = useListAction( listMedia, {
		filter: {
			...( type && { media_type: type } ),
			...( search && { search } ),
		},
		limit: 30,
	} );
	const items = list.data?.pages.flatMap( ( page ) => page.items ) ?? [];
	const [ added, setAdded ] = useState< number[] >( [] );
	// Whoever uploads a file wants to use it.
	const found = items.filter( ( { id } ) => added.includes( id ) );
	if ( found.length ) {
		setAdded(
			added.filter( ( id ) => ! found.some( ( one ) => one.id === id ) )
		);
		setChosen( isMultiple ? [ ...chosen, ...found ] : found.slice( 0, 1 ) );
	}
	const toggle = ( item: MediaItem ) =>
		setChosen( ( old ) =>
			old.some( ( { id } ) => id === item.id )
				? old.filter( ( { id } ) => id !== item.id )
				: [ ...( isMultiple ? old : [] ), item ]
		);
	return (
		<Dialog
			title={ title }
			isOpen
			isWide
			onClose={ onClose }
			footer={
				<ActionRow>
					<Button onPress={ onClose }>
						{ __( 'Cancel', 'pressylo' ) }
					</Button>
					<Button
						kind="main"
						isDisabled={ ! chosen.length }
						onPress={ () => onChoose( chosen ) }
					>
						{ __( 'Use it', 'pressylo' ) }
					</Button>
				</ActionRow>
			}
		>
			<div className="flex flex-wrap items-end gap-3">
				<SearchField
					label={ __( 'Search in the library', 'pressylo' ) }
					value={ text }
					onChange={ setText }
					className="min-w-0 flex-[1_1_14rem]"
				/>
				<UploadButton
					type={ type }
					isMultiple={ isMultiple }
					onUploaded={ ( files ) => {
						setText( '' );
						setAdded( files.map( ( { id } ) => id ) );
						void queryClient.invalidateQueries( {
							queryKey: [ 'media_library' ],
						} );
					} }
				/>
			</div>
			{ list.isPending && <Skeleton /> }
			{ list.error && (
				<ErrorState
					error={ list.error }
					onRetry={ () => void list.refetch() }
				/>
			) }
			{ list.isSuccess && ! items.length && (
				<EmptyState
					icon={ Images }
					title={
						search
							? __( 'Nothing fits this search', 'pressylo' )
							: __( 'No files yet', 'pressylo' )
					}
				/>
			) }
			<ul className="grid grid-cols-[repeat(auto-fill,minmax(8.5rem,1fr))] gap-3">
				{ items.map( ( item ) => {
					const isChosen = chosen.some(
						( { id } ) => id === item.id
					);
					return (
						<li key={ item.id }>
							<button
								type="button"
								aria-pressed={ isChosen }
								onClick={ () => toggle( item ) }
								onDoubleClick={ () => onChoose( [ item ] ) }
								className={ joinClasses(
									'grid w-full gap-1 rounded-md border-2 p-1 text-start',
									isChosen
										? 'border-accent bg-accent-subtle'
										: 'border-transparent hover:bg-sunken'
								) }
							>
								<span className="block aspect-[3/2] w-full overflow-hidden rounded-sm bg-sunken">
									<MediaPreview item={ item } />
								</span>
								<span className="truncate text-[13px] font-medium">
									{ item.title || item.file_name }
								</span>
								<span className="truncate text-xs text-muted">
									{ item.credit ||
										formatDate( item.uploaded_at ) }
								</span>
							</button>
						</li>
					);
				} ) }
			</ul>
			{ list.hasNextPage && (
				<Button
					isPending={ list.isFetchingNextPage }
					onPress={ () => void list.fetchNextPage() }
				>
					{ __( 'Show more', 'pressylo' ) }
				</Button>
			) }
			{ isMultiple && chosen.length > 0 && (
				<p role="status" className="text-muted">
					{ sprintf(
						/* translators: %d: number of files. */
						__( 'Chosen: %d', 'pressylo' ),
						chosen.length
					) }
				</p>
			) }
		</Dialog>
	);
}
