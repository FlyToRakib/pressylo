/**
 * The editor: one page for writing, with everything else beside it.
 */
import { Loaded, NotFound } from '@pressylo/app';
import { can, getStart, runAction, useAction, useChange } from '@pressylo/data';
import {
	Button,
	Dialog,
	getButtonClasses,
	IconButton,
	joinClasses,
	Menu,
	Notice,
	showError,
	showMessage,
	Skeleton,
} from '@pressylo/ui';
import { Link, useNavigate, useParams } from '@tanstack/react-router';
import { __, sprintf } from '@wordpress/i18n';
import {
	ArrowLeft,
	CloudAlert,
	CloudCheck,
	CloudUpload,
	Ellipsis,
	Eye,
	type LucideIcon,
	PanelRight,
} from 'lucide-react';
import { type ReactNode, useEffect, useState } from 'react';
import {
	type Article,
	compareRevisions,
	getArticle,
	markAsReviewed,
} from './article-actions';
import { nameArticle } from './article-names';
import { ArticleSettings, type Fields } from './article-settings';
import { hasBlockEditor } from './block-editor';
import { PublishDialog } from './publish-dialog';
import { StageBadge } from './stage-badge';
import { useArticleLock } from './use-article-lock';
import { useArticleSteps } from './use-article-steps';
import { type Draft, isOnWebsite, useDraft } from './use-draft';
import { WritingArea } from './writing-area';

function SavingSign( { draft }: { draft: Draft } ) {
	const isPublic = isOnWebsite( draft.article.status );
	const [ Icon, text ] = (
		{
			saved: [ CloudCheck, __( 'Saved', 'pressylo' ) ],
			changed: [
				CloudUpload,
				isPublic
					? __( 'Not on the website yet', 'pressylo' )
					: __( 'Writing', 'pressylo' ),
			],
			saving: [ CloudUpload, __( 'Saving…', 'pressylo' ) ],
			offline: [
				CloudAlert,
				__( 'No connection. It is saved later.', 'pressylo' ),
			],
			conflict: [ CloudAlert, __( 'Not saved', 'pressylo' ) ],
			refused: [ CloudAlert, __( 'Not saved', 'pressylo' ) ],
		} satisfies Record< Draft[ 'state' ], [ LucideIcon, string ] >
	 )[ draft.state ];
	return (
		<span
			role="status"
			className="flex min-w-0 items-center gap-1.5 text-[13px] text-muted"
		>
			<Icon size={ 16 } aria-hidden className="shrink-0" />
			<span className="truncate max-sm:sr-only">{ text }</span>
		</span>
	);
}

/** Everything that this person has to know before going on. */
function Notices( {
	draft,
	lock,
	onReload,
	onShowAutosave,
}: {
	draft: Draft;
	lock: ReturnType< typeof useArticleLock >;
	onReload: () => void;
	/** Null when there is none. */
	onShowAutosave: ( () => void ) | null;
} ) {
	const { article, state, error } = draft;
	const review = useChange( markAsReviewed, { onFinished: draft.accept } );
	return (
		<div className="grid gap-2 empty:hidden [&:not(:empty)]:p-3">
			{ lock.holder && (
				<Notice
					tone="warning"
					action={
						<Button
							isPending={ lock.isPending }
							onPress={ lock.takeOver }
						>
							{ __( 'Write anyway', 'pressylo' ) }
						</Button>
					}
				>
					{ sprintf(
						/* translators: %s: name of a person. */
						__( '%s is writing here now.', 'pressylo' ),
						lock.holder
					) }
				</Notice>
			) }
			{ state === 'conflict' && (
				<Notice
					tone="danger"
					action={
						<span className="flex flex-wrap gap-2">
							<Button onPress={ onReload }>
								{ __( 'Show the other', 'pressylo' ) }
							</Button>
							<Button onPress={ draft.keepOwn }>
								{ __( 'Keep mine', 'pressylo' ) }
							</Button>
						</span>
					}
				>
					{ __(
						'Somebody else has saved this article in the meantime. The other text stays in the history.',
						'pressylo'
					) }
				</Notice>
			) }
			{ state === 'refused' && error && (
				<Notice
					tone="danger"
					action={
						<Button onPress={ () => void draft.save( false ) }>
							{ __( 'Try again', 'pressylo' ) }
						</Button>
					}
				>
					{ Object.values( draft.errors ).join( ' ' ) ||
						error.message }
				</Notice>
			) }
			{ onShowAutosave && (
				<Notice
					action={
						<Button onPress={ onShowAutosave }>
							{ __( 'Go on with it', 'pressylo' ) }
						</Button>
					}
				>
					{ __(
						'You have written more here, and it is not on the website yet.',
						'pressylo'
					) }
				</Notice>
			) }
			{ article.needs_review && (
				<Notice
					tone="warning"
					action={
						article.allowed_actions.includes( 'publish' ) && (
							<Button
								isPending={ review.isPending }
								onPress={ () =>
									review.mutate( draft.getReference(), {
										onError: showError,
									} )
								}
							>
								{ __( 'I have checked it', 'pressylo' ) }
							</Button>
						)
					}
				>
					{ __(
						'A person must check this article before it is published.',
						'pressylo'
					) }
				</Notice>
			) }
		</div>
	);
}

function SidePanel( {
	tab,
	onTab,
	settings,
	block,
}: {
	tab: 'article' | 'block';
	onTab: ( tab: 'article' | 'block' ) => void;
	settings: ReactNode;
	block: ReactNode;
} ) {
	const tabs = [
		{ key: 'article', label: __( 'Article', 'pressylo' ) },
		{ key: 'block', label: __( 'Paragraph', 'pressylo' ) },
	] as const;
	return (
		<>
			<div className="sticky top-0 z-10 flex border-b border-line bg-card">
				{ tabs.map( ( { key, label } ) => (
					<button
						key={ key }
						type="button"
						aria-pressed={ tab === key }
						onClick={ () => onTab( key ) }
						className={ joinClasses(
							'min-h-12 flex-1 border-b-2 font-semibold -outline-offset-2',
							tab === key
								? 'border-accent text-accent-text'
								: 'border-transparent text-muted'
						) }
					>
						{ label }
					</button>
				) ) }
			</div>
			{ /* Both stay, so nothing that was opened is closed again. */ }
			<div hidden={ tab !== 'article' }>{ settings }</div>
			<div hidden={ tab !== 'block' } className="bg-white text-black">
				{ block }
			</div>
		</>
	);
}

function Editor( {
	article: first,
	hasNewerText,
	onReload,
}: {
	article: Article;
	/** The text was taken from what this person had not published. */
	hasNewerText: boolean;
	onReload: ( text?: Partial< Article > ) => void;
} ) {
	const navigate = useNavigate();
	const canEdit = first.allowed_actions.includes( 'edit' );
	const lock = useArticleLock( first.id, canEdit );
	const canWrite = canEdit && ! lock.holder;
	const draft = useDraft( first, canWrite );
	const { article, save } = draft;
	const isPublic = isOnWebsite( article.status );
	const [ isPublishing, setPublishing ] = useState( false );
	const [ isPanelOpen, setPanelOpen ] = useState( false );
	const [ tab, setTab ] = useState< 'article' | 'block' >( 'article' );
	/** On a phone the panel comes and goes, what was chosen stays. */
	const [ fields, setFields ] = useState< Fields >( first );
	const isWide = useIsWide();
	const steps = useArticleSteps(
		{
			canCreate: can( 'create_articles' ),
			canUnpublish: article.allowed_actions.includes( 'unpublish' ),
			canTrash: article.allowed_actions.includes( 'trash' ),
			canDelete: false,
		},
		() => void navigate( { to: '/articles' } )
	);
	const update = async () => {
		if ( await save( true ) ) {
			showMessage(
				isPublic
					? __( 'The website shows the new text.', 'pressylo' )
					: __( 'Saved.', 'pressylo' )
			);
			return true;
		}
		return false;
	};
	useEffect( () => {
		// The unpublished text is shown, so it counts as a change.
		if ( hasNewerText ) {
			draft.change( {
				headline: first.headline,
				standfirst: first.standfirst,
				content: () => first.content,
			} );
		}
		// eslint-disable-next-line react-hooks/exhaustive-deps -- Once.
	}, [] );
	useEffect( () => {
		const onKeyDown = ( event: KeyboardEvent ) => {
			if (
				( event.ctrlKey || event.metaKey ) &&
				event.key.toLowerCase() === 's'
			) {
				event.preventDefault();
				void save( ! isPublic );
			}
		};
		window.addEventListener( 'keydown', onKeyDown );
		return () => window.removeEventListener( 'keydown', onKeyDown );
	}, [ save, isPublic ] );

	const settings = (
		<fieldset disabled={ ! canWrite } className="min-w-0">
			<ArticleSettings
				fields={ fields }
				setFields={ setFields }
				errors={ draft.errors }
				onChange={ draft.change }
			/>
		</fieldset>
	);
	return (
		<div className="-m-4 flex h-[calc(100dvh-3.5rem)] flex-col max-md:h-[calc(100dvh-7rem)] md:-m-6">
			<header className="flex min-h-14 flex-wrap items-center gap-2 border-b border-line bg-card px-3 py-2">
				<Link
					to="/articles"
					aria-label={ __( 'To all articles', 'pressylo' ) }
					className="grid size-11 place-items-center rounded-md text-muted hover:bg-sunken md:size-9"
				>
					<ArrowLeft
						size={ 18 }
						aria-hidden
						className="rtl:rotate-180"
					/>
				</Link>
				<h1 className="sr-only">{ nameArticle( article.headline ) }</h1>
				<StageBadge stage={ article.stage } />
				<SavingSign draft={ draft } />
				<div className="ms-auto flex items-center gap-1.5">
					<a
						href={ article.preview_url }
						target="_blank"
						rel="noreferrer"
						aria-label={ __( 'Look at it (new tab)', 'pressylo' ) }
						onClick={ ( event ) => {
							// The website shows what is saved.
							event.preventDefault();
							const page = window.open( '', '_blank' );
							void save( false ).then( () =>
								page?.location.assign( article.preview_url )
							);
						} }
						className={ joinClasses(
							getButtonClasses( 'quiet' ),
							'px-2.5'
						) }
					>
						<Eye size={ 18 } aria-hidden />
					</a>
					{ ! isWide && (
						<IconButton
							icon={ PanelRight }
							label={ __(
								'Settings of the article',
								'pressylo'
							) }
							onPress={ () => setPanelOpen( true ) }
						/>
					) }
					<Menu
						label={ __( 'Actions', 'pressylo' ) }
						trigger={
							<IconButton
								icon={ Ellipsis }
								label={ __( 'Actions', 'pressylo' ) }
							/>
						}
						items={ steps.getItems( {
							...article,
							...draft.getReference(),
						} ) }
					/>
					{ canWrite && isPublic && (
						<Button
							kind="main"
							isPending={ draft.state === 'saving' }
							isDisabled={ draft.state === 'saved' }
							onPress={ () => void update() }
						>
							{ __( 'Update', 'pressylo' ) }
						</Button>
					) }
					{ canWrite &&
						( ! isPublic || article.status === 'future' ) &&
						article.allowed_actions.includes( 'publish' ) && (
							<Button
								kind={ isPublic ? 'normal' : 'main' }
								onPress={ () =>
									void save( true ).then(
										( isSaved ) =>
											isSaved && setPublishing( true )
									)
								}
							>
								{ __( 'Publish', 'pressylo' ) }
							</Button>
						) }
				</div>
			</header>
			<Notices
				draft={ draft }
				lock={ lock }
				onReload={ () => onReload() }
				onShowAutosave={
					first.autosave_id && ! hasNewerText && canWrite
						? () =>
								void runAction( compareRevisions, {
									article_id: first.id,
									from_revision_id: first.autosave_id,
								} ).then(
									( { from } ) => onReload( from ),
									showError
								)
						: null
				}
			/>
			<div className="flex min-h-0 flex-1">
				<WritingArea
					article={ first }
					isDisabled={ ! canWrite }
					onChange={ draft.change }
				>
					{ ( block ) => {
						const panel = (
							<SidePanel
								tab={ tab }
								onTab={ setTab }
								settings={ settings }
								block={ block }
							/>
						);
						return isWide ? (
							<aside
								aria-label={ __(
									'Settings of the article',
									'pressylo'
								) }
								className="w-80 shrink-0 overflow-y-auto border-s border-line bg-card"
							>
								{ panel }
							</aside>
						) : (
							<Dialog
								kind="drawer"
								title={ __(
									'Settings of the article',
									'pressylo'
								) }
								isOpen={ isPanelOpen }
								onClose={ () => setPanelOpen( false ) }
							>
								<div className="-mx-5 -my-4">{ panel }</div>
							</Dialog>
						);
					} }
				</WritingArea>
			</div>
			{ isPublishing && (
				<PublishDialog
					draft={ draft }
					onClose={ () => setPublishing( false ) }
				/>
			) }
			{ steps.question }
		</div>
	);
}

const WIDE = '(min-width: 1100px)';

function useIsWide() {
	const [ isWide, setWide ] = useState(
		() => window.matchMedia( WIDE ).matches
	);
	useEffect( () => {
		const query = window.matchMedia( WIDE );
		const change = () => setWide( query.matches );
		query.addEventListener( 'change', change );
		return () => query.removeEventListener( 'change', change );
	}, [] );
	return isWide;
}

export default function ArticleScreen() {
	const id = Number( useParams( { strict: false } ).id );
	const isKnown = Number.isInteger( id ) && id > 0;
	const isReady = hasBlockEditor();
	/** Whether the server made this page for this article. */
	const isOwnPage = getStart().page_path === `articles/${ id }`;
	const question = useAction(
		getArticle,
		{ article_id: id },
		{ isEnabled: isKnown && ( isReady || isOwnPage ) }
	);
	/** Counts how often the editor began again. */
	const [ opened, setOpened ] = useState< {
		turn: number;
		article: Article | null;
		hasNewerText: boolean;
	} >( { turn: 0, article: null, hasNewerText: false } );
	useEffect( () => {
		// The editor of WordPress comes with the page of the article.
		if ( isKnown && ! isReady && ! isOwnPage ) {
			window.location.reload();
		}
	}, [ isKnown, isReady, isOwnPage ] );
	const { data } = question;
	const isOther = data && opened.article?.id !== data.id;
	useEffect( () => {
		if ( isOther ) {
			setOpened( ( { turn } ) => ( {
				turn: turn + 1,
				article: data,
				hasNewerText: false,
			} ) );
		}
	}, [ isOther, data ] );
	if ( ! isKnown ) {
		return <NotFound />;
	}
	if ( ! isReady && ! isOwnPage ) {
		return <Skeleton lines={ 8 } />;
	}
	const reload = async ( text?: Partial< Article > ) => {
		const newest = await question.refetch();
		if ( newest.data ) {
			setOpened( ( { turn } ) => ( {
				turn: turn + 1,
				article: { ...newest.data!, ...text },
				hasNewerText: Boolean( text ),
			} ) );
		}
	};
	return (
		<Loaded questions={ [ question ] }>
			{ () =>
				! isReady ? (
					<Notice tone="danger">
						{ __(
							'The editor could not be loaded. Please open the page again.',
							'pressylo'
						) }
					</Notice>
				) : (
					opened.article &&
					opened.article.id === id && (
						<Editor
							key={ opened.turn }
							article={ opened.article }
							hasNewerText={ opened.hasNewerText }
							onReload={ ( text ) => void reload( text ) }
						/>
					)
				)
			}
		</Loaded>
	);
}
