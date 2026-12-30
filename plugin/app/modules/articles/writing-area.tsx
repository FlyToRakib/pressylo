/**
 * Where the article is written: kicker, headline, standfirst and text on one
 * sheet, as readers see them.
 */
import { MediaDialog, type MediaItem } from '@pressylo/app';
import { getStart } from '@pressylo/data';
import { IconButton } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { Redo2, Undo2 } from 'lucide-react';
import {
	type KeyboardEvent,
	type ReactNode,
	useEffect,
	useMemo,
	useRef,
	useState,
} from 'react';
import type { Article } from './article-actions';
import {
	type BlockMedia,
	describeForBlock,
	getWordPress,
	prepareBlockEditor,
	uploadForBlock,
} from './block-editor';
import type { Draft } from './use-draft';

/** Written into the frame of the text, which does not know our stylesheet. */
const SHEET = `
.pressylo-words { box-sizing: border-box; max-inline-size: 45rem; margin: 2rem auto 1.5rem; padding-inline: 1rem; display: grid; gap: .5rem; }
.pressylo-words textarea { inline-size: 100%; padding: .25rem 0; border: 0; border-block-end: 1px solid transparent; background: none; color: inherit; font: inherit; line-height: 1.25; resize: none; field-sizing: content; overflow: hidden; }
.pressylo-words textarea:focus { outline: 0; border-block-end-color: currentColor; }
.pressylo-words textarea::placeholder { color: inherit; opacity: .62; }
.pressylo-words .pressylo-kicker { font-size: .9375rem; font-weight: 600; }
.pressylo-words .pressylo-headline { font-size: clamp(1.625rem, 5vw, 2.375rem); font-weight: 700; }
.pressylo-words .pressylo-standfirst { font-size: 1.125rem; line-height: 1.5; }
.is-root-container.is-root-container { padding: 0 1rem 40vh; }
.is-root-container > :where(:not(.alignwide, .alignfull)) { max-inline-size: 43rem; margin-inline: auto; }
`;

interface MediaUploadProps {
	allowedTypes?: string[];
	multiple?: boolean;
	gallery?: boolean;
	title?: string;
	onSelect: ( media: BlockMedia | BlockMedia[] ) => void;
	onClose?: () => void;
	render: ( controls: { open: () => void } ) => ReactNode;
}

const KINDS = [ 'image', 'video', 'audio' ] as const;

/** Opens our library where a block of WordPress asks for a file. */
function MediaUpload( {
	allowedTypes,
	multiple,
	gallery,
	title,
	onSelect,
	onClose,
	render,
}: MediaUploadProps ) {
	const [ isOpen, setOpen ] = useState( false );
	const isMultiple = Boolean( multiple || gallery );
	const type =
		allowedTypes?.length === 1
			? KINDS.find( ( kind ) => allowedTypes[ 0 ]!.startsWith( kind ) )
			: undefined;
	const close = () => {
		setOpen( false );
		onClose?.();
	};
	return (
		<>
			{ render( { open: () => setOpen( true ) } ) }
			{ isOpen && (
				<MediaDialog
					title={ title || __( 'Media', 'pressylo' ) }
					type={ type }
					isMultiple={ isMultiple }
					onClose={ close }
					onChoose={ ( items: MediaItem[] ) => {
						const media = items.map( describeForBlock );
						if ( media[ 0 ] ) {
							onSelect( isMultiple ? media : media[ 0 ] );
						}
						close();
					} }
				/>
			) }
		</>
	);
}

type WordField = 'kicker' | 'headline' | 'standfirst';

/** A page has only a headline. */
export type Written = Pick< Article, 'headline' | 'content' > &
	Partial< Pick< Article, 'kicker' | 'standfirst' > >;

function Words( {
	article,
	isDisabled,
	isSuggesting,
	onChange,
}: {
	article: Written;
	isDisabled: boolean;
	isSuggesting: boolean;
	onChange: Draft[ 'change' ];
} ) {
	const isPage = article.kicker === undefined;
	const [ words, setWords ] = useState( {
		kicker: article.kicker ?? '',
		headline: article.headline,
		standfirst: article.standfirst ?? '',
	} );
	const fields: Array< {
		name: WordField;
		label: string;
		maxLength: number;
	} > = [
		{ name: 'kicker', label: __( 'Kicker', 'pressylo' ), maxLength: 190 },
		{
			name: 'headline',
			label: isPage
				? __( 'Title', 'pressylo' )
				: __( 'Headline', 'pressylo' ),
			maxLength: 300,
		},
		{
			name: 'standfirst',
			label: __( 'Introduction', 'pressylo' ),
			maxLength: 1000,
		},
	];
	return (
		<div className="pressylo-words">
			{ fields
				.filter( ( { name } ) => ! isPage || name === 'headline' )
				.map( ( { name, label, maxLength } ) => (
					<textarea
						key={ name }
						rows={ 1 }
						aria-label={ label }
						placeholder={ label }
						maxLength={ maxLength }
						readOnly={
							isDisabled || ( isSuggesting && name === 'kicker' )
						}
						value={ words[ name ] }
						className={ `pressylo-${ name }` }
						onChange={ ( event ) => {
							// None of them has more than one paragraph.
							const value = event.target.value.replace(
								/\s*\n\s*/g,
								' '
							);
							setWords( { ...words, [ name ]: value } );
							onChange( { [ name ]: value } );
						} }
					/>
				) ) }
		</div>
	);
}

export function WritingArea( {
	article,
	isDisabled,
	isSuggesting = false,
	onChange,
	children,
}: {
	/** As it was when it was opened. */
	article: Written;
	isDisabled: boolean;
	/** Then only what readers read can be changed. */
	isSuggesting?: boolean;
	onChange: Draft[ 'change' ];
	/** Stands beside the text and gets the settings of the chosen block. */
	children: ( blockSettings: ReactNode ) => ReactNode;
} ) {
	prepareBlockEditor( MediaUpload as never );
	const {
		blockEditor: {
			BlockCanvas,
			BlockEditorKeyboardShortcuts,
			BlockEditorProvider,
			BlockInspector,
			BlockList,
			BlockToolbar,
			Inserter,
		},
		blocks: { parse, serialize },
		components: { SlotFillProvider },
		compose: { useStateWithHistory },
	} = getWordPress();
	const [ first ] = useState( () => ( {
		blocks: parse( article.content ),
	} ) );
	const history = useStateWithHistory( first );
	const { blocks, selection } = history.value;
	const settings = useMemo(
		() => ( {
			...getStart().editor,
			mediaUpload: uploadForBlock,
			hasFixedToolbar: true,
			isPreviewMode: false,
			templateLock: isDisabled ? 'all' : false,
			bodyPlaceholder: __( 'Write, or type / to choose', 'pressylo' ),
		} ),
		[ isDisabled ]
	);
	const styles = useMemo(
		() => [
			...( ( getStart().editor?.styles as object[] | undefined ) ?? [] ),
			{ css: SHEET },
		],
		[]
	);
	/** Typing, undo and redo all end here. */
	const seen = useRef( first.blocks );
	useEffect( () => {
		if ( blocks === seen.current ) {
			return;
		}
		// When it opens, the editor completes blocks without changing them.
		const isOnlyOpened =
			seen.current === first.blocks &&
			serialize( blocks ) === serialize( first.blocks );
		if ( ! isOnlyOpened && ! isDisabled ) {
			seen.current = blocks;
			onChange( { content: () => serialize( blocks ) } );
		}
		// eslint-disable-next-line react-hooks/exhaustive-deps -- Only the text matters.
	}, [ blocks ] );
	const undo = () => history.undo();
	const redo = () => history.redo();
	const onKeyDown = ( event: KeyboardEvent ) => {
		if (
			! ( event.ctrlKey || event.metaKey ) ||
			event.key.toLowerCase() !== 'z' ||
			// Fields undo their own letters.
			( event.target as Element ).matches( 'textarea, input' )
		) {
			return;
		}
		event.preventDefault();
		if ( event.shiftKey ) {
			redo();
		} else {
			undo();
		}
	};
	return (
		<SlotFillProvider>
			<BlockEditorProvider
				value={ blocks }
				selection={ selection }
				settings={ settings }
				onInput={ ( newBlocks, options ) =>
					history.setValue(
						{ blocks: newBlocks, selection: options.selection },
						true
					)
				}
				onChange={ ( newBlocks, options ) =>
					history.setValue(
						{ blocks: newBlocks, selection: options.selection },
						false
					)
				}
			>
				<BlockEditorKeyboardShortcuts.Register />
				{ /* eslint-disable-next-line jsx-a11y/no-static-element-interactions -- Only listens to shortcuts. */ }
				<div
					onKeyDown={ onKeyDown }
					className="flex min-h-0 min-w-0 flex-1 flex-col"
				>
					<div
						role="toolbar"
						aria-label={ __( 'Tools for the text', 'pressylo' ) }
						className="pressylo-paper flex min-h-12 items-center gap-1 overflow-x-auto border-b border-line px-2"
					>
						<Inserter rootClientId={ null } />
						<IconButton
							icon={ Undo2 }
							label={ __( 'Undo', 'pressylo' ) }
							isDisabled={ ! history.hasUndo }
							onPress={ undo }
						/>
						<IconButton
							icon={ Redo2 }
							label={ __( 'Redo', 'pressylo' ) }
							isDisabled={ ! history.hasRedo }
							onPress={ redo }
						/>
						<BlockToolbar hideDragHandle />
					</div>
					<div className="min-h-0 flex-1 bg-white">
						<BlockCanvas height="100%" styles={ styles }>
							<Words
								article={ article }
								isDisabled={ isDisabled }
								isSuggesting={ isSuggesting }
								onChange={ onChange }
							/>
							<BlockList />
						</BlockCanvas>
					</div>
				</div>
				{ children(
					<div className="pressylo-paper">
						<BlockInspector />
					</div>
				) }
			</BlockEditorProvider>
		</SlotFillProvider>
	);
}
