import {
	ListPage,
	type ReadyView,
	useDeskChoices,
	useListState,
	useSectionChoices,
} from '@pressylo/app';
import {
	can,
	formatDateTime,
	formatTimeAgo,
	getToday,
	useChange,
} from '@pressylo/data';
import {
	Badge,
	Button,
	getButtonClasses,
	IconButton,
	joinClasses,
	Menu,
	showError,
} from '@pressylo/ui';
import { Link, useNavigate } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import {
	Columns3,
	Ellipsis,
	Newspaper,
	PenLine,
	Sparkles,
	Trash2,
} from 'lucide-react';
import { useEffect, useRef } from 'react';
import {
	createArticle,
	listArticles,
	type ListedArticle,
} from './article-actions';
import { getArticleBulk } from './article-bulk';
import { getStages, getStoryFormats, nameArticle } from './article-names';
import { StageBadge } from './stage-badge';
import { WriteDialog } from '../ai/write-dialog';
import { useAi } from '../ai/use-ai';
import { useArticleSteps } from './use-article-steps';

function Headline( { article }: { article: ListedArticle } ) {
	const content = (
		<>
			<span
				className={ joinClasses(
					'h-12 w-18 shrink-0 overflow-hidden rounded-sm bg-sunken',
					! article.image_url && 'max-md:hidden'
				) }
			>
				{ article.image_url && (
					<img
						src={ article.image_url }
						alt=""
						loading="lazy"
						className="size-full object-cover"
					/>
				) }
			</span>
			<span className="min-w-0 break-words">
				{ nameArticle( article.headline ) }
			</span>
		</>
	);
	const classes = 'flex min-h-11 items-center gap-3 font-semibold';
	return (
		<div className="grid gap-1">
			{ article.status === 'trash' ? (
				<span className={ classes }>{ content }</span>
			) : (
				<Link
					to={ `/articles/${ article.id }` }
					className={ `${ classes } hover:underline` }
				>
					{ content }
				</Link>
			) }
			{ ( article.is_breaking ||
				article.needs_review ||
				article.retracted_at ) && (
				<span className="flex flex-wrap gap-1">
					{ article.is_breaking && (
						<Badge tone="danger">
							{ __( 'Breaking', 'pressylo' ) }
						</Badge>
					) }
					{ article.retracted_at && (
						<Badge tone="danger">
							{ __( 'Retracted', 'pressylo' ) }
						</Badge>
					) }
					{ article.needs_review && (
						<Badge tone="warning">
							{ __( 'Please check', 'pressylo' ) }
						</Badge>
					) }
				</span>
			) }
		</div>
	);
}

const getReadyViews = (): ReadyView[] => [
	{ label: __( 'Mine', 'pressylo' ), settings: { is_own: 'true' } },
	...( can( 'publish_articles' ) || can( 'approve_section_edit' )
		? [
				{
					label: __( 'Needs edit', 'pressylo' ),
					settings: { needs_edit: 'true' },
				},
				{
					label: __( 'Late', 'pressylo' ),
					settings: { is_late: 'true' },
				},
			]
		: [] ),
	{
		label: __( 'Scheduled', 'pressylo' ),
		settings: { stage: 'scheduled' },
	},
	{
		label: __( 'Published today', 'pressylo' ),
		settings: { published_from: getToday(), post_status: 'publish' },
	},
];

export default function ArticlesScreen() {
	const { state, change } = useListState();
	const navigate = useNavigate();
	const isTrash = state.is_in_trash === 'true';
	const create = useChange( createArticle, {
		onFinished: ( { id } ) =>
			void navigate( { to: `/articles/${ id }`, replace: true } ),
	} );
	const add = () => create.mutate( {}, { onError: showError } );
	// The command "New article" leads here. One visit makes one article.
	const isAsked = useRef( false );
	useEffect( () => {
		if ( state.new && ! isAsked.current ) {
			isAsked.current = true;
			change( { new: '' } );
			add();
		}
		// eslint-disable-next-line react-hooks/exhaustive-deps -- Only the address matters.
	}, [ state.new ] );
	const steps = useArticleSteps( {
		canCreate: can( 'create_articles' ),
		canUnpublish: can( 'unpublish_articles' ),
		canTrash: can( 'delete_articles' ) || can( 'edit_own_articles' ),
		canDelete: can( 'delete_articles' ),
	} );
	const ai = useAi();
	const sections = useSectionChoices();
	const desks = useDeskChoices();
	return (
		<>
			<ListPage
				screen="articles"
				title={
					isTrash
						? __( 'Trash', 'pressylo' )
						: __( 'Articles', 'pressylo' )
				}
				action={ listArticles }
				searchLabel={ __(
					'Search in headlines and texts',
					'pressylo'
				) }
				hiddenFilters={ [
					'is_in_trash',
					'is_own',
					'needs_edit',
					'is_late',
					'post_status',
				] }
				views={ isTrash ? [] : getReadyViews() }
				bulk={ getArticleBulk( isTrash, sections, desks ) }
				filters={ [
					{
						name: 'stage',
						label: __( 'Stage', 'pressylo' ),
						choices: getStages(),
					},
					{
						name: 'section_id',
						label: __( 'Section', 'pressylo' ),
						choices: sections,
					},
					...( desks.length
						? [
								{
									name: 'desk_id',
									label: __( 'Desk', 'pressylo' ),
									choices: desks,
								},
							]
						: [] ),
					{
						name: 'story_format',
						label: __( 'Kind', 'pressylo' ),
						choices: getStoryFormats(),
					},
					{
						name: 'author_id',
						label: __( 'Author', 'pressylo' ),
						isPerson: true,
					},
					{
						name: 'published_from',
						label: __( 'Published from', 'pressylo' ),
					},
					{
						name: 'published_until',
						label: __( 'Published until', 'pressylo' ),
					},
				] }
				actions={
					<>
						<Link
							to="/articles/board"
							className={ getButtonClasses() }
						>
							<Columns3 size={ 16 } aria-hidden />
							{ __( 'Board', 'pressylo' ) }
						</Link>
						<Button
							icon={ isTrash ? Newspaper : Trash2 }
							onPress={ () =>
								change( {
									is_in_trash: isTrash ? '' : 'true',
								} )
							}
						>
							{ isTrash
								? __( 'All articles', 'pressylo' )
								: __( 'Trash', 'pressylo' ) }
						</Button>
						{ can( 'create_articles' ) &&
							ai.canDo( 'whole_article' ) && (
								<Button
									icon={ Sparkles }
									onPress={ () => change( { ai: '1' } ) }
								>
									{ __( 'Write with AI', 'pressylo' ) }
								</Button>
							) }
						{ can( 'create_articles' ) && (
							<Button
								kind="main"
								icon={ PenLine }
								isPending={ create.isPending }
								onPress={ add }
							>
								{ __( 'New article', 'pressylo' ) }
							</Button>
						) }
					</>
				}
				columns={ [
					{
						key: 'headline',
						label: __( 'Headline', 'pressylo' ),
						isTitle: true,
						render: ( article ) => <Headline article={ article } />,
					},
					{
						key: 'stage',
						label: __( 'Stage', 'pressylo' ),
						render: ( { stage } ) => <StageBadge stage={ stage } />,
					},
					{
						key: 'section',
						label: __( 'Section', 'pressylo' ),
						render: ( { section_name: name } ) => name,
					},
					{
						key: 'authors',
						label: __( 'Authors', 'pressylo' ),
						render: ( { author_names: names } ) =>
							names.join( ', ' ),
					},
					{
						key: 'published_at',
						label: __( 'Published', 'pressylo' ),
						sort: 'published',
						isExtra: true,
						render: ( { published_at: moment } ) =>
							formatDateTime( moment ),
					},
					{
						key: 'updated_at',
						label: __( 'Changed', 'pressylo' ),
						sort: 'updated',
						render: ( { updated_at: moment } ) =>
							formatTimeAgo( moment ),
					},
					{
						key: 'menu',
						label: '',
						render: ( article ) => (
							<Menu
								label={ __( 'Actions', 'pressylo' ) }
								trigger={
									<IconButton
										icon={ Ellipsis }
										label={ __( 'Actions', 'pressylo' ) }
									/>
								}
								items={ steps.getItems( article ) }
							/>
						),
					},
				] }
				empty={ {
					icon: Newspaper,
					title: isTrash
						? __( 'The trash is empty', 'pressylo' )
						: __( 'No articles yet', 'pressylo' ),
					text: isTrash
						? __(
								'Articles stay here for 30 days after you throw them away.',
								'pressylo'
							)
						: __( 'Write the first one.', 'pressylo' ),
				} }
			/>
			{ steps.question }
			{ state.ai && ai.canDo( 'whole_article' ) && (
				<WriteDialog onClose={ () => change( { ai: '' } ) } />
			) }
		</>
	);
}
