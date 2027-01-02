/**
 * The editor: one page for writing, with everything else beside it.
 */
import { Loaded, NotFound } from '@pressylo/app';
import {
	can,
	formatDateTime,
	getStart,
	isModuleOn,
	runAction,
	useAction,
	useChange,
} from '@pressylo/data';
import {
	Button,
	Dialog,
	getButtonClasses,
	IconButton,
	joinClasses,
	Menu,
	Notice,
	reloadPage,
	showError,
	showMessage,
	Skeleton,
	useScreenWidth,
} from '@pressylo/ui';
import { Link, useNavigate, useParams } from '@tanstack/react-router';
import { __, sprintf } from '@wordpress/i18n';
import {
	ArrowLeft,
	CloudAlert,
	CloudCheck,
	CloudUpload,
	CornerUpLeft,
	Ellipsis,
	Eye,
	FilePenLine,
	FileX2,
	type LucideIcon,
	PanelRight,
} from 'lucide-react';
import { type ReactNode, useEffect, useRef, useState } from 'react';
import { EditorialCommentList } from '../workflow/editorial-comments';
import { ProgressGroup } from '../workflow/progress-group';
import { nameSending, useStageSteps } from '../workflow/use-stage-steps';
import {
	getArticleProgress,
	type Progress,
} from '../workflow/workflow-actions';
import {
	type Article,
	compareRevisions,
	getArticle,
	markAsReviewed,
} from './article-actions';
import { nameArticle } from './article-names';
import { ArticleAi } from '../ai/article-ai';
import { ImproveText } from '../ai/improve-text';
import { useAi } from '../ai/use-ai';
import { ArticlePhotocards } from '../photocards/article-photocards';
import { ArticleCoverage } from '../coverage/article-coverage';
import { ArticleSocial } from '../social-publishing/article-social';
import { BothVersions } from './both-versions';
import { forgetKeptText, type KeptText, readKeptText } from './kept-text';
import { ArticleParts } from './article-parts';
import { ArticleSearch } from './article-search';
import { ArticleSettings, type Fields, Group } from './article-settings';
import { hasBlockEditor } from './block-editor';
import { ChosenText } from './chosen-text';
import { CorrectionDialog } from './correction-dialog';
import { PublishDialog } from './publish-dialog';
import { StageBadge } from './stage-badge';
import { SuggestDialog } from './suggest-dialog';
import { useArticleLock } from './use-article-lock';
import { useArticleSteps } from './use-article-steps';
import { type Draft, isOnWebsite, useDraft } from './use-draft';
import { WritingArea } from './writing-area';

function SavingSign( {
	draft,
	isSuggesting,
}: {
	draft: Draft;
	isSuggesting: boolean;
} ) {
	const isPublic = isOnWebsite( draft.article.status );
	const [ Icon, text ] = (
		{
			saved: [ CloudCheck, __( 'Saved', 'pressylo' ) ],
			changed: [
				CloudUpload,
				isPublic && ! isSuggesting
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
	progress,
	isSuggesting,
	kept,
	onTakeKept,
	onForgetKept,
	onReload,
	onShowAutosave,
}: {
	/** Text of an earlier visit that never reached the server. */
	kept: KeptText | null;
	onTakeKept: () => void;
	onForgetKept: () => void;
	draft: Draft;
	progress: Progress | undefined;
	isSuggesting: boolean;
	lock: ReturnType< typeof useArticleLock >;
	onReload: () => void;
	/** Null when there is none. */
	onShowAutosave: ( () => void ) | null;
} ) {
	const { article, state, error } = draft;
	const review = useChange( markAsReviewed, { onFinished: draft.accept } );
	const [ isComparing, setComparing ] = useState( false );
	return (
		<div className="grid gap-2 empty:hidden [&:not(:empty)]:p-3">
			{ isComparing && (
				<BothVersions
					draft={ draft }
					onTakeOther={ () => {
						draft.forget();
						onReload();
					} }
					onClose={ () => setComparing( false ) }
				/>
			) }
			{ kept && (
				<Notice
					tone="warning"
					action={
						<span className="flex flex-wrap gap-2">
							<Button onPress={ onTakeKept }>
								{ __( 'Go on with it', 'pressylo' ) }
							</Button>
							<Button onPress={ onForgetKept }>
								{ __( 'Throw it away', 'pressylo' ) }
							</Button>
						</span>
					}
				>
					{ sprintf(
						/* translators: %s: date and time. */
						__(
							'Text from %s could not be sent. It is still on this device.',
							'pressylo'
						),
						formatDateTime( kept.saved_at )
					) }
				</Notice>
			) }
			{ isSuggesting && (
				<Notice>
					{ __(
						'You are writing a suggestion. The website changes only when an editor says yes.',
						'pressylo'
					) }
				</Notice>
			) }
			{ article.retracted_at && (
				<Notice tone="danger">
					{ __(
						'This article was retracted. Readers see only the explanation.',
						'pressylo'
					) }
				</Notice>
			) }
			{ progress?.pending_edits.map( ( edit ) => (
				<Notice
					key={ edit.id }
					tone="warning"
					action={
						<Link
							to={ `/articles/${ article.id }/changes/${ edit.id }` }
							className={ getButtonClasses() }
						>
							{ __( 'Look at it', 'pressylo' ) }
						</Link>
					}
				>
					{ edit.is_own
						? __(
								'Your suggestion waits for an editor.',
								'pressylo'
							)
						: sprintf(
								/* translators: %s: name of a person. */
								__( '%s suggests a change.', 'pressylo' ),
								edit.submitted_by_name
							) }
				</Notice>
			) ) }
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
							<Button onPress={ () => setComparing( true ) }>
								{ __( 'Show both', 'pressylo' ) }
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

type Tab = 'article' | 'block' | 'comments';

function SidePanel( {
	tab,
	onTab,
	settings,
	block,
	comments,
	commentCount,
}: {
	tab: Tab;
	onTab: ( tab: Tab ) => void;
	settings: ReactNode;
	block: ReactNode;
	comments: ReactNode;
	commentCount: number;
} ) {
	/** What somebody has begun to write stays when the tab changes. */
	const wasOpened = useRef( false );
	wasOpened.current ||= tab === 'comments';
	const tabs = [
		{ key: 'article', label: __( 'Article', 'pressylo' ) },
		{ key: 'block', label: __( 'Paragraph', 'pressylo' ) },
		{
			key: 'comments',
			label: commentCount
				? sprintf(
						/* translators: %d: number of comments. */
						__( 'Comments (%d)', 'pressylo' ),
						commentCount
					)
				: __( 'Comments', 'pressylo' ),
		},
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
			<div hidden={ tab !== 'comments' }>
				{ wasOpened.current && comments }
			</div>
		</>
	);
}

function Editor( {
	article: first,
	hasNewerText,
	isSuggesting,
	onReload,
}: {
	article: Article;
	/** The text was taken from what this person had not published. */
	hasNewerText: boolean;
	/** Somebody who may not change the website writes a suggestion. */
	isSuggesting: boolean;
	onReload: ( options?: ReloadOptions ) => void;
} ) {
	const navigate = useNavigate();
	const canEdit = first.allowed_actions.includes( 'edit' );
	const lock = useArticleLock( first.id, canEdit );
	/** Only the words for search engines, or only the pictures. */
	const mayChangePart =
		! isSuggesting &&
		[ 'edit_seo', 'edit_gallery' ].some( ( part ) =>
			first.allowed_actions.includes( part )
		);
	const canWrite = isSuggesting || ( canEdit && ! lock.holder );
	const draft = useDraft( first, canWrite, isSuggesting );
	const { article, save } = draft;
	const [ kept, setKept ] = useState( () =>
		canWrite && ! hasNewerText ? readKeptText( first.id ) : null
	);
	const isPublic = isOnWebsite( article.status );
	const [ isPublishing, setPublishing ] = useState( false );
	const [ isPanelOpen, setPanelOpen ] = useState( false );
	const [ tab, setTab ] = useState< Tab >( 'article' );
	const [ asked, setAsked ] = useState<
		'' | 'suggest' | 'correct' | 'retract'
	>( '' );
	const {
		data: progress,
		isPending: isProgressPending,
		refetch,
	} = useAction( getArticleProgress, { article_id: first.id } );
	const stageSteps = useStageSteps( () => onReload() );
	/** On a phone the panel comes and goes, what was chosen stays. */
	const [ fields, setFields ] = useState< Fields >( first );
	const isWide = useScreenWidth( 1100 );
	const ai = useAi();
	/** Readers can be told about it. A person can still change it. */
	const noteHelp = () => {
		if ( fields.ai_use === 'none' ) {
			setFields( ( old ) => ( { ...old, ai_use: 'assisted' } ) );
			draft.change( { ai_use: 'assisted' } );
		}
	};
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
	/** Pictures, topics and the like tick things on the checklist. */
	const isSaving = draft.state === 'saving';
	const wasSaving = useRef( false );
	useEffect( () => {
		if ( wasSaving.current && ! isSaving ) {
			void refetch();
		}
		wasSaving.current = isSaving;
	}, [ isSaving, refetch ] );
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

	const canPublish =
		canWrite && article.allowed_actions.includes( 'publish' );
	/** Somebody else has to look at it first. */
	const isBlocked = Boolean( progress?.publish_problems.length );
	const movable = progress &&
		! isSuggesting && {
			...progress,
			id: first.id,
			headline: article.headline,
			// Read when it is sent, because saving before makes a new version.
			get version() {
				return draft.getReference().version;
			},
		};
	const saveAnd = ( step: () => void ) =>
		void save( true ).then( ( isSaved ) => isSaved && step() );
	const moreItems = [
		...( movable && ! isPublic ? stageSteps.getItems( movable ) : [] ).map(
			( item, place ) => ( {
				...item,
				startsGroup: place === 0,
				onSelect: () => saveAnd( item.onSelect ),
			} )
		),
		...( article.allowed_actions.includes( 'correct' )
			? [
					{
						key: 'correct',
						label: __( 'Publish a correction', 'pressylo' ),
						icon: FilePenLine,
						startsGroup: true,
						onSelect: () => setAsked( 'correct' ),
					},
					...( article.retracted_at
						? []
						: [
								{
									key: 'retract',
									label: __(
										'Retract the article',
										'pressylo'
									),
									icon: FileX2,
									isDanger: true,
									onSelect: () => setAsked( 'retract' ),
								},
							] ),
				]
			: [] ),
	];

	const progressGroup = progress && (
		<Group title={ __( 'Stage', 'pressylo' ) } isOpen={ ! isPublic }>
			<ProgressGroup
				progress={ progress }
				canCheck={ canWrite || progress.may_send }
			/>
		</Group>
	);
	const searchGroup = isModuleOn( 'seo' ) && (
		<Group title={ __( 'How it is found', 'pressylo' ) }>
			<ArticleSearch
				articleId={ first.id }
				isSaving={ isSaving }
				canRepair={ canWrite && ! isSuggesting && ! isPublic }
				getVersion={ () => draft.getReference().version }
				saveAnd={ saveAnd }
				onRepaired={ () => onReload() }
			/>
		</Group>
	);
	const aiGroup = ai.isKnown && ! isSuggesting && (
		<Group title={ __( 'AI', 'pressylo' ) } isOpen={ ! isPublic }>
			<ArticleAi
				articleId={ first.id }
				canWrite={ canWrite }
				isLocked={ isPublic && draft.state !== 'saved' }
				getVersion={ () => draft.getReference().version }
				saveAnd={ saveAnd }
				onText={ ( text ) => {
					noteHelp();
					saveAnd( () => onReload( { text } ) );
				} }
				onChanged={ () => onReload() }
			/>
		</Group>
	);
	const cardsGroup = can( 'create_photocards' ) && (
		<Group title={ __( 'Photocards', 'pressylo' ) }>
			<ArticlePhotocards articleId={ first.id } />
		</Group>
	);
	const coverageGroup = isModuleOn( 'coverage' ) &&
		can( 'manage_coverage' ) && (
			<Group title={ __( 'Special coverage', 'pressylo' ) }>
				<ArticleCoverage articleId={ first.id } />
			</Group>
		);
	const socialGroup = isModuleOn( 'social_publishing' ) &&
		can( 'publish_social' ) && (
			<Group title={ __( 'Social networks', 'pressylo' ) }>
				<ArticleSocial articleId={ first.id } isPublic={ isPublic } />
			</Group>
		);
	const settings = (
		<fieldset disabled={ ! canWrite || isSuggesting } className="min-w-0">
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
				<SavingSign draft={ draft } isSuggesting={ isSuggesting } />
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
						items={ [
							...steps.getItems( {
								...article,
								...draft.getReference(),
							} ),
							...moreItems,
						] }
					/>
					{ isSuggesting && (
						<>
							<Button
								onPress={ () => {
									draft.forget();
									onReload();
								} }
							>
								{ __( 'Cancel', 'pressylo' ) }
							</Button>
							<Button
								kind="main"
								isDisabled={ draft.state === 'saved' }
								onPress={ () => setAsked( 'suggest' ) }
							>
								{ __( 'Send', 'pressylo' ) }
							</Button>
						</>
					) }
					{ ! isSuggesting &&
						article.allowed_actions.includes( 'suggest' ) && (
							<Button
								kind="main"
								onPress={ () =>
									onReload( { isSuggesting: true } )
								}
							>
								{ __( 'Suggest a change', 'pressylo' ) }
							</Button>
						) }
					{ movable &&
						! isPublic &&
						isWide &&
						movable.return_stages.includes( 'returned' ) && (
							<Button
								icon={ CornerUpLeft }
								onPress={ () =>
									saveAnd( () =>
										stageSteps.goBack( movable, 'returned' )
									)
								}
							>
								{ __( 'Send back', 'pressylo' ) }
							</Button>
						) }
					{ movable &&
						! isPublic &&
						movable.may_send &&
						( ! canPublish || isBlocked ) && (
							<Button
								kind="main"
								isPending={ stageSteps.isPending }
								onPress={ () =>
									saveAnd( () => stageSteps.send( movable ) )
								}
							>
								{ nameSending( movable.stage ) }
							</Button>
						) }
					{ canWrite && isPublic && ! isSuggesting && (
						<Button
							kind="main"
							isPending={ draft.state === 'saving' }
							isDisabled={ draft.state === 'saved' }
							onPress={ () => void update() }
						>
							{ __( 'Update', 'pressylo' ) }
						</Button>
					) }
					{ canPublish &&
						! isProgressPending &&
						( isPublic
							? article.status === 'future'
							: ! isBlocked ) && (
							<Button
								kind={ isPublic ? 'normal' : 'main' }
								onPress={ () =>
									void save( true ).then(
										( isSaved ) =>
											void (
												isSaved &&
												draft
													.refresh()
													.catch( () => {} )
													.then( () =>
														setPublishing( true )
													)
											)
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
				progress={ progress }
				isSuggesting={ isSuggesting }
				kept={ kept }
				onTakeKept={ () => {
					const { saved_at: savedAt, ...text } = kept!;
					void savedAt;
					onReload( { text } );
				} }
				onForgetKept={ () => {
					forgetKeptText( first.id );
					setKept( null );
				} }
				onReload={ () => onReload() }
				onShowAutosave={
					first.autosave_id && ! hasNewerText && canWrite
						? () =>
								void runAction( compareRevisions, {
									article_id: first.id,
									from_revision_id: first.autosave_id,
								} ).then(
									( { from } ) => onReload( { text: from } ),
									showError
								)
						: null
				}
			/>
			<div className="flex min-h-0 flex-1">
				<WritingArea
					article={ first }
					isDisabled={ ! canWrite }
					isSuggesting={ isSuggesting }
					onChange={ draft.change }
				>
					{ ( block ) => {
						const panel = (
							<SidePanel
								tab={ tab }
								onTab={ setTab }
								settings={
									<>
										{ progressGroup }
										{ aiGroup }
										{ mayChangePart ? (
											<ArticleParts
												key={ first.version }
												first={ first }
												version={ first.version }
												onSaved={ () => onReload() }
											/>
										) : (
											settings
										) }
										{ searchGroup }
										{ cardsGroup }
										{ coverageGroup }
										{ socialGroup }
									</>
								}
								block={
									<>
										{ block }
										{ canWrite &&
											ai.canDo( 'writing_help' ) && (
												<ImproveText
													articleId={ first.id }
													onHelped={ noteHelp }
												/>
											) }
									</>
								}
								commentCount={
									progress?.open_comment_count ?? 0
								}
								comments={
									<ChosenText>
										{ ( text ) => (
											<EditorialCommentList
												articleId={ first.id }
												quote={ text }
											/>
										) }
									</ChosenText>
								}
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
			{ asked === 'suggest' && (
				<SuggestDialog
					draft={ draft }
					onFinished={ () => onReload() }
					onClose={ () => setAsked( '' ) }
				/>
			) }
			{ ( asked === 'correct' || asked === 'retract' ) && (
				<CorrectionDialog
					article={ article }
					version={ draft.getReference().version }
					isRetraction={ asked === 'retract' }
					onRetracted={ draft.accept }
					onClose={ () => setAsked( '' ) }
				/>
			) }
			{ stageSteps.question }
			{ steps.question }
		</div>
	);
}

interface ReloadOptions {
	/** What this person had written and not published. */
	text?: Partial< Article >;
	isSuggesting?: boolean;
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
		isSuggesting: boolean;
	} >( {
		turn: 0,
		article: null,
		hasNewerText: false,
		isSuggesting: false,
	} );
	useEffect( () => {
		// The editor of WordPress comes with the page of the article.
		if ( isKnown && ! isReady && ! isOwnPage ) {
			reloadPage();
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
				isSuggesting: false,
			} ) );
		}
	}, [ isOther, data ] );
	if ( ! isKnown ) {
		return <NotFound />;
	}
	if ( ! isReady && ! isOwnPage ) {
		return <Skeleton lines={ 8 } />;
	}
	const reload = async ( {
		text,
		isSuggesting = false,
	}: ReloadOptions = {} ) => {
		const newest = await question.refetch();
		if ( newest.data ) {
			setOpened( ( { turn } ) => ( {
				turn: turn + 1,
				article: { ...newest.data!, ...text },
				hasNewerText: Boolean( text ),
				isSuggesting,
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
							isSuggesting={ opened.isSuggesting }
							onReload={ ( options ) => void reload( options ) }
						/>
					)
				)
			}
		</Loaded>
	);
}
