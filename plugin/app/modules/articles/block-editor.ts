/**
 * The block editor of WordPress. Its files stand only in the page of an
 * article, so they are taken from there and not imported.
 */
import type { MediaItem } from '@pressylo/app';
import { uploadFile } from '@pressylo/data';
import type { ComponentType, ReactNode } from 'react';
import { registerPaidLink } from './paid-link';

export interface Block {
	clientId: string;
	attributes: Record< string, unknown >;
}

interface History {
	value: { blocks: Block[]; selection?: unknown };
	setValue: ( value: History[ 'value' ], isStaged: boolean ) => void;
	undo: () => void;
	redo: () => void;
	hasUndo: boolean;
	hasRedo: boolean;
}

/** Only what is used here. */
interface WordPress {
	blockEditor: {
		BlockEditorProvider: ComponentType< {
			value: Block[];
			selection?: unknown;
			settings: Record< string, unknown >;
			onInput: (
				blocks: Block[],
				options: { selection?: unknown }
			) => void;
			onChange: (
				blocks: Block[],
				options: { selection?: unknown }
			) => void;
			children: ReactNode;
		} >;
		BlockCanvas: ComponentType< {
			height: string;
			styles: unknown;
			children: ReactNode;
		} >;
		BlockList: ComponentType;
		BlockToolbar: ComponentType< { hideDragHandle: boolean } >;
		BlockInspector: ComponentType;
		BlockEditorKeyboardShortcuts: { Register: ComponentType };
		Inserter: ComponentType< { rootClientId: null } >;
	};
	blockLibrary: { registerCoreBlocks: () => void };
	blocks: {
		parse: ( content: string ) => Block[];
		serialize: ( blocks: Block[] ) => string;
		getBlockType: ( name: string ) => object | undefined;
	};
	data: {
		useSelect: < Value >(
			read: (
				select: ( store: 'core/block-editor' ) => {
					getSelectedBlock: () => Block | null;
				}
			) => Value,
			needs: unknown[]
		) => Value;
		useDispatch: ( store: 'core/block-editor' ) => {
			updateBlockAttributes: (
				clientId: string,
				attributes: Record< string, unknown >
			) => void;
		};
	};
	components: { SlotFillProvider: ComponentType< { children: ReactNode } > };
	compose: {
		useStateWithHistory: ( first: History[ 'value' ] ) => History;
	};
	hooks: {
		addFilter: (
			hook: string,
			name: string,
			change: () => unknown
		) => void;
	};
}

export const getWordPress = () => ( window as unknown as { wp: WordPress } ).wp;

/** False when the page was opened from another page of the Newsroom. */
export const hasBlockEditor = () =>
	Boolean( ( window as { wp?: Partial< WordPress > } ).wp?.blockLibrary );

/** A file as the blocks know it. */
export interface BlockMedia {
	id: number;
	url: string;
	link: string;
	alt: string;
	caption: string;
	title: string;
	mime: string;
	type: string;
	media_type: 'image' | 'file';
}

export const describeForBlock = ( item: MediaItem ): BlockMedia => ( {
	id: item.id,
	url: item.url,
	link: item.url,
	alt: item.alt_text,
	// WordPress puts it into the text as code.
	caption: item.caption,
	title: item.title,
	mime: item.mime_type,
	type: item.media_type,
	media_type: item.media_type === 'image' ? 'image' : 'file',
} );

/**
 * Files that are dropped into the text.
 *
 * @param options              From the block.
 * @param options.filesList    What was dropped.
 * @param options.onFileChange Gets the files when they are there.
 * @param options.onError      Gets what went wrong.
 */
export async function uploadForBlock( {
	filesList,
	onFileChange,
	onError,
}: {
	filesList: ArrayLike< File >;
	onFileChange: ( media: BlockMedia[] ) => void;
	onError?: ( error: Error ) => void;
} ) {
	const done: BlockMedia[] = [];
	for ( const file of Array.from( filesList ) ) {
		try {
			const { id, url } = await uploadFile( file );
			const type = file.type.split( '/' )[ 0 ] ?? '';
			done.push( {
				id,
				url,
				link: url,
				alt: '',
				caption: '',
				title: file.name.replace( /\.[^.]+$/, '' ),
				mime: file.type,
				type,
				media_type: type === 'image' ? 'image' : 'file',
			} );
		} catch ( error ) {
			onError?.( error as Error );
		}
	}
	if ( done.length ) {
		onFileChange( done );
	}
}

let isPrepared = false;

/**
 * Registers the blocks and our media library, once.
 *
 * @param MediaUpload Opens the library for a block.
 */
export function prepareBlockEditor( MediaUpload: ComponentType< never > ) {
	if ( isPrepared ) {
		return;
	}
	isPrepared = true;
	const wp = getWordPress();
	wp.hooks.addFilter(
		'editor.MediaUpload',
		'pressylo/media-library',
		() => MediaUpload
	);
	if ( ! wp.blocks.getBlockType( 'core/paragraph' ) ) {
		wp.blockLibrary.registerCoreBlocks();
	}
	registerPaidLink();
}
