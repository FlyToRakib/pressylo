/**
 * Earlier versions of an article, and what is different.
 */
import { Loaded, NotFound, Question } from '@pressylo/app';
import {
	type ActionOutput,
	formatDateTime,
	formatNumber,
	useAction,
	useChange,
} from '@pressylo/data';
import {
	Badge,
	Button,
	Card,
	getButtonClasses,
	joinClasses,
	PageHeader,
	showMessage,
} from '@pressylo/ui';
import { Link, useNavigate, useParams } from '@tanstack/react-router';
import { __, _n, sprintf } from '@wordpress/i18n';
import { ArrowLeft, Undo2 } from 'lucide-react';
import { useMemo, useState } from 'react';
import {
	type Article,
	compareRevisions,
	getArticle,
	listRevisions,
	restoreRevision,
} from './article-actions';
import { nameArticle } from './article-names';
import { compareTexts, readPlainText } from './compare-texts';

type Version = ActionOutput< 'articles.compare_revisions' >[ 'from' ];

/** Deleted words are struck out, new ones underlined: not only a color. */
function Difference( { before, after }: { before: string; after: string } ) {
	const pieces = useMemo(
		() => compareTexts( before, after ),
		[ before, after ]
	);
	return (
		<div className="leading-relaxed whitespace-pre-wrap">
			{ pieces.map( ( { text, kind }, place ) => {
				if ( kind === 'same' ) {
					return <span key={ place }>{ text }</span>;
				}
				const Tag = kind === 'gone' ? 'del' : 'ins';
				return (
					<Tag
						key={ place }
						className={ joinClasses(
							'rounded-sm px-0.5',
							kind === 'gone'
								? 'bg-danger-subtle text-danger line-through'
								: 'bg-success-subtle text-success underline'
						) }
					>
						{ text }
					</Tag>
				);
			} ) }
		</div>
	);
}

const write = ( { headline, standfirst, content }: Version ) =>
	[ headline, standfirst, readPlainText( content ) ]
		.filter( Boolean )
		.join( '\n\n' );

function VersionView( {
	article,
	revisionId,
}: {
	article: Article;
	revisionId: number;
} ) {
	const navigate = useNavigate();
	const [ isAsked, setAsked ] = useState( false );
	const both = useAction( compareRevisions, {
		article_id: article.id,
		from_revision_id: revisionId,
	} );
	const isSame =
		both.data && write( both.data.from ) === write( both.data.to );
	const restore = useChange( restoreRevision, {
		onFinished: () => {
			showMessage( __( 'The earlier version is back.', 'pressylo' ) );
			void navigate( { to: `/articles/${ article.id }` } );
		},
	} );
	return (
		<Loaded questions={ [ both ] }>
			{ () => (
				<Card
					title={ formatDateTime( both.data!.from.saved_at ) }
					action={
						! isSame &&
						article.allowed_actions.includes( 'edit' ) && (
							<Button
								icon={ Undo2 }
								onPress={ () => setAsked( true ) }
							>
								{ __( 'Bring back', 'pressylo' ) }
							</Button>
						)
					}
				>
					<p className="mb-3 text-muted">
						{ isSame
							? __( 'The text is the same as now.', 'pressylo' )
							: __(
									'Struck out: was there then. Underlined: came later.',
									'pressylo'
								) }
					</p>
					<Difference
						before={ write( both.data!.from ) }
						after={ write( both.data!.to ) }
					/>
					{ isAsked && (
						<Question
							title={ __(
								'Bring this version back?',
								'pressylo'
							) }
							confirmLabel={ __( 'Bring back', 'pressylo' ) }
							isPending={ restore.isPending }
							error={ restore.error }
							isDanger={ false }
							onConfirm={ () =>
								restore.mutate( {
									article_id: article.id,
									version: article.version,
									revision_id: revisionId,
								} )
							}
							onClose={ () => setAsked( false ) }
						>
							{ __(
								'The version of now is kept in the history.',
								'pressylo'
							) }
						</Question>
					) }
				</Card>
			) }
		</Loaded>
	);
}

export default function HistoryScreen() {
	const id = Number( useParams( { strict: false } ).id );
	const [ chosen, setChosen ] = useState( 0 );
	const isKnown = Number.isInteger( id ) && id > 0;
	const input = { article_id: id };
	const article = useAction( getArticle, input, { isEnabled: isKnown } );
	const list = useAction( listRevisions, input, { isEnabled: isKnown } );
	if ( ! isKnown ) {
		return <NotFound />;
	}
	const versions = list.data?.items ?? [];
	const current = chosen || versions[ 0 ]?.id;
	return (
		<Loaded questions={ [ article, list ] }>
			{ () => (
				<>
					<PageHeader
						title={ nameArticle( article.data!.headline ) }
						description={ __( 'Earlier versions', 'pressylo' ) }
						actions={
							<Link
								to={ `/articles/${ id }` }
								className={ getButtonClasses() }
							>
								<ArrowLeft
									size={ 16 }
									aria-hidden
									className="rtl:rotate-180"
								/>
								{ __( 'To the article', 'pressylo' ) }
							</Link>
						}
					/>
					<div className="grid items-start gap-4 lg:grid-cols-[18rem_1fr]">
						<Card isFlush>
							{ ! versions.length && (
								<p className="p-4 text-muted">
									{ __(
										'No earlier version yet.',
										'pressylo'
									) }
								</p>
							) }
							<ul className="max-lg:max-h-60 max-lg:overflow-y-auto">
								{ versions.map( ( version ) => (
									<li
										key={ version.id }
										className="border-b border-line last:border-b-0"
									>
										<button
											type="button"
											aria-pressed={
												version.id === current
											}
											onClick={ () =>
												setChosen( version.id )
											}
											className={ joinClasses(
												'grid w-full gap-0.5 px-4 py-2.5 text-start -outline-offset-2',
												version.id === current
													? 'bg-accent-subtle text-accent-text'
													: 'hover:bg-sunken'
											) }
										>
											<span className="flex flex-wrap gap-2 font-semibold">
												{ formatDateTime(
													version.saved_at
												) }
												{ version.is_autosave && (
													<Badge>
														{ __(
															'Not saved',
															'pressylo'
														) }
													</Badge>
												) }
											</span>
											<span className="text-[13px]">
												{ [
													version.author_name,
													sprintf(
														/* translators: %s: number of words. */
														_n(
															'%s word',
															'%s words',
															version.word_count,
															'pressylo'
														),
														formatNumber(
															version.word_count
														)
													),
												]
													.filter( Boolean )
													.join( ' · ' ) }
											</span>
										</button>
									</li>
								) ) }
							</ul>
						</Card>
						{ current && (
							<VersionView
								key={ current }
								article={ article.data! }
								revisionId={ current }
							/>
						) }
					</div>
				</>
			) }
		</Loaded>
	);
}
