/**
 * Everything that AI can do for an article, inside the editor.
 */
import { useAction, useChange } from '@pressylo/data';
import { Button, Notice, showError, showMessage, Skeleton } from '@pressylo/ui';
import { __, sprintf } from '@wordpress/i18n';
import {
	AlignLeft,
	Check,
	CircleDashed,
	Heading,
	Languages,
	ListChecks,
	type LucideIcon,
	Megaphone,
	SearchCheck,
	WandSparkles,
} from 'lucide-react';
import { type ComponentType, useEffect, useRef, useState } from 'react';
import {
	type AiWork,
	confirmAiClaim,
	continueAiDraft,
	getAiWork,
	undoAiChange,
} from './ai-actions';
import { getFieldNames, PrepareDialog } from './prepare-dialog';
import {
	ChannelTextsDialog,
	ClaimsDialog,
	HeadlinesDialog,
	StandfirstDialog,
	SummaryDialog,
	type TextDialogProps,
} from './text-dialogs';
import { TranslateDialog } from './translate-dialog';
import { type AiTask, useAi } from './use-ai';

const POLL_MILLISECONDS = 4000;

/** How far a draft is. Somebody can leave and come back. */
function DraftSteps( {
	articleId,
	work,
}: {
	articleId: number;
	work: AiWork;
} ) {
	const goOn = useChange( continueAiDraft );
	return (
		<>
			<ol className="grid gap-1.5" aria-live="polite">
				{ work.steps.map( ( { label, is_done: isDone } ) => (
					<li key={ label } className="flex items-center gap-2">
						{ isDone ? (
							<Check
								size={ 16 }
								aria-hidden
								className="text-success"
							/>
						) : (
							<CircleDashed
								size={ 16 }
								aria-hidden
								className="text-muted"
							/>
						) }
						{ label }
						{ isDone && (
							<span className="sr-only">
								{ __( 'Done', 'pressylo' ) }
							</span>
						) }
					</li>
				) ) }
			</ol>
			{ work.status === 'working' ? (
				<p className="text-muted">
					{ __(
						'AI is writing. You can leave this page. You get a message when it is done.',
						'pressylo'
					) }
				</p>
			) : (
				<Notice
					tone="danger"
					action={
						<Button
							isPending={ goOn.isPending }
							onPress={ () =>
								goOn.mutate(
									{ article_id: articleId },
									{ onError: showError }
								)
							}
						>
							{ __( 'Continue', 'pressylo' ) }
						</Button>
					}
				>
					{ work.problem }
				</Notice>
			) }
		</>
	);
}

/** Sentences without a source. The article cannot be published before. */
function Claims( { articleId, work }: { articleId: number; work: AiWork } ) {
	const confirm = useChange( confirmAiClaim, { refreshes: [ 'workflow' ] } );
	const open = work.claims.filter(
		( { is_confirmed: isConfirmed } ) => ! isConfirmed
	);
	if ( ! open.length ) {
		return null;
	}
	return (
		<section className="grid gap-3">
			<Notice tone="warning">
				{ __(
					'Check these sentences, or delete them in the text.',
					'pressylo'
				) }
			</Notice>
			<ul className="grid gap-3">
				{ open.map( ( { number, text, reason } ) => (
					<li key={ number } className="grid gap-1">
						<q className="wrap-anywhere">{ text }</q>
						<span className="text-[13px] text-muted">
							{ reason }
						</span>
						<Button
							className="justify-self-start"
							icon={ Check }
							isPending={
								confirm.isPending &&
								confirm.variables.number === number
							}
							onPress={ () =>
								confirm.mutate(
									{ article_id: articleId, number },
									{ onError: showError }
								)
							}
						>
							{ __( 'I have checked it', 'pressylo' ) }
						</Button>
					</li>
				) ) }
			</ul>
		</section>
	);
}

function Sources( { sources }: Pick< AiWork, 'sources' > ) {
	if ( ! sources.length ) {
		return null;
	}
	return (
		<section className="grid gap-1">
			<h3 className="font-semibold">{ __( 'Sources', 'pressylo' ) }</h3>
			<ul>
				{ sources.map(
					( { title, url, is_readable: isReadable }, place ) => (
						<li key={ `${ place }-${ url }` }>
							{ url ? (
								<a
									href={ url }
									target="_blank"
									rel="noopener noreferrer"
									className="inline-flex min-h-11 items-center wrap-anywhere text-accent-text underline md:min-h-8"
								>
									{ title || url }
								</a>
							) : (
								title
							) }
							{ ! isReadable && (
								<span className="block text-muted">
									{ __( 'Could not be read.', 'pressylo' ) }
								</span>
							) }
						</li>
					)
				) }
			</ul>
		</section>
	);
}

function Changes( {
	articleId,
	changes,
	canUndo,
	getVersion,
	onUndone,
}: {
	articleId: number;
	changes: AiWork[ 'changes' ];
	canUndo: boolean;
	getVersion: () => number;
	onUndone: () => void;
} ) {
	const undo = useChange( undoAiChange, {
		refreshes: [ 'articles', 'seo', 'workflow' ],
		onFinished: () => {
			showMessage( __( 'It is as before.', 'pressylo' ) );
			onUndone();
		},
	} );
	if ( ! changes.length ) {
		return null;
	}
	const names: Record< string, string > = getFieldNames();
	return (
		<section className="grid gap-2">
			<h3 className="font-semibold">
				{ __( 'Filled in by AI', 'pressylo' ) }
			</h3>
			<ul className="grid gap-2">
				{ changes.map( ( { id, label, fields } ) => {
					const text = fields
						.map( ( field ) => names[ field ] )
						.filter( Boolean )
						.join( ', ' );
					return (
						<li key={ id } className="grid gap-1">
							<span>{ text || label }</span>
							{ canUndo && (
								<Button
									className="justify-self-start"
									aria-label={ sprintf(
										/* translators: %s: names of fields. */
										__( 'Undo: %s', 'pressylo' ),
										text || label
									) }
									isPending={
										undo.isPending &&
										undo.variables.change_id === id
									}
									onPress={ () =>
										undo.mutate(
											{
												article_id: articleId,
												version: getVersion(),
												change_id: id,
											},
											{ onError: showError }
										)
									}
								>
									{ __( 'Undo', 'pressylo' ) }
								</Button>
							) }
						</li>
					);
				} ) }
			</ul>
		</section>
	);
}

interface Help {
	key: string;
	task: AiTask;
	label: string;
	icon: LucideIcon;
	Dialog: ComponentType< TextDialogProps >;
}

const getHelps = (): Help[] => [
	{
		key: 'headlines',
		task: 'writing_help',
		label: __( 'Ideas for the headline', 'pressylo' ),
		icon: Heading,
		Dialog: HeadlinesDialog,
	},
	{
		key: 'standfirst',
		task: 'writing_help',
		label: __( 'Write the introduction', 'pressylo' ),
		icon: AlignLeft,
		Dialog: StandfirstDialog,
	},
	{
		key: 'summary',
		task: 'writing_help',
		label: __( 'Summary and key points', 'pressylo' ),
		icon: ListChecks,
		Dialog: SummaryDialog,
	},
	{
		key: 'claims',
		task: 'claim_check',
		label: __( 'Find what needs a check', 'pressylo' ),
		icon: SearchCheck,
		Dialog: ClaimsDialog,
	},
	{
		key: 'channels',
		task: 'channel_texts',
		label: __( 'Texts for other channels', 'pressylo' ),
		icon: Megaphone,
		Dialog: ChannelTextsDialog,
	},
	{
		key: 'translate',
		task: 'translation',
		label: __( 'Translate', 'pressylo' ),
		icon: Languages,
		Dialog: TranslateDialog,
	},
];

export function ArticleAi( {
	articleId,
	isLocked,
	canWrite,
	getVersion,
	saveAnd,
	onText,
	onChanged,
}: {
	articleId: number;
	/** The website shows an older text, so AI would read the wrong one. */
	isLocked: boolean;
	canWrite: boolean;
	getVersion: () => number;
	/** Saves what was typed, then goes on. */
	saveAnd: ( step: () => void ) => void;
	/** Puts words into the editor. */
	onText: TextDialogProps[ 'onText' ];
	/** The server has changed the article. */
	onChanged: () => void;
} ) {
	const ai = useAi();
	const [ open, setOpen ] = useState( '' );
	const [ isWorking, setWorking ] = useState( false );
	const { data: work } = useAction(
		getAiWork,
		{ article_id: articleId },
		isWorking ? { interval: POLL_MILLISECONDS } : {}
	);
	const status = work?.status;
	const oldStatus = useRef( status );
	useEffect( () => {
		setWorking( status === 'working' );
		if ( oldStatus.current === 'working' && status === 'finished' ) {
			onChanged();
		}
		oldStatus.current = status;
		// eslint-disable-next-line react-hooks/exhaustive-deps -- Only the end of the work matters.
	}, [ status ] );
	if ( ! work ) {
		return <Skeleton lines={ 2 } />;
	}
	if ( status === 'working' || status === 'failed' ) {
		return <DraftSteps articleId={ articleId } work={ work } />;
	}
	const helps = getHelps().filter( ( { task } ) => ai.canDo( task ) );
	const OpenDialog = helps.find( ( { key } ) => key === open )?.Dialog;
	const shared = {
		articleId,
		getVersion,
		onClose: () => setOpen( '' ),
	};
	return (
		<>
			<Claims articleId={ articleId } work={ work } />
			{ canWrite && isLocked && helps.length > 0 && (
				<p className="text-muted">
					{ __(
						'Press "Update" first. Then AI reads your newest text.',
						'pressylo'
					) }
				</p>
			) }
			{ canWrite && (
				<div className="grid gap-2">
					{ ai.canDo( 'preparation' ) && (
						<Button
							icon={ WandSparkles }
							kind="main"
							isDisabled={ isLocked }
							onPress={ () =>
								saveAnd( () => setOpen( 'prepare' ) )
							}
						>
							{ __( 'Prepare the article', 'pressylo' ) }
						</Button>
					) }
					{ helps.map( ( { key, label, icon } ) => (
						<Button
							key={ key }
							icon={ icon }
							isDisabled={ isLocked }
							onPress={ () => saveAnd( () => setOpen( key ) ) }
						>
							{ label }
						</Button>
					) ) }
				</div>
			) }
			<Sources sources={ work.sources } />
			<Changes
				articleId={ articleId }
				changes={ work.changes }
				canUndo={ canWrite && ! isLocked }
				getVersion={ getVersion }
				onUndone={ onChanged }
			/>
			{ ai.isKnown && ! ai.isConnected && (
				<p className="text-muted">
					{ __(
						'No AI service is connected. The owner does this in the settings.',
						'pressylo'
					) }
				</p>
			) }
			{ OpenDialog && (
				<OpenDialog
					{ ...shared }
					onText={ onText }
					onSaved={ onChanged }
				/>
			) }
			{ open === 'prepare' && (
				<PrepareDialog
					{ ...shared }
					task="preparation"
					onAccepted={ onChanged }
				/>
			) }
		</>
	);
}
