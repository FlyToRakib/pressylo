/**
 * Comments of readers. One press for each decision.
 */
import { type Bulk, ListPage } from '@pressylo/app';
import { formatTimeAgo, runAction, useChange } from '@pressylo/data';
import {
	Badge,
	Button,
	IconButton,
	Menu,
	type MenuItem,
	showError,
} from '@pressylo/ui';
import { Link } from '@tanstack/react-router';
import { __, sprintf } from '@wordpress/i18n';
import {
	Ban,
	Check,
	ExternalLink,
	MessageCircle,
	MoreHorizontal,
	Pencil,
	Star,
	Trash2,
} from 'lucide-react';
import { useState } from 'react';
import {
	approveComment,
	type Comment,
	highlightComment,
	listComments,
	markAsSpam,
	trashComment,
} from './comment-actions';
import { useCommentAdvice } from '../ai/comment-advice';
import { CommentTextDialog } from './comment-text-dialog';

const getStates = () => [
	{
		value: 'waiting',
		label: __( 'Waiting', 'pressylo' ),
		tone: 'warning' as const,
	},
	{
		value: 'approved',
		label: __( 'Public', 'pressylo' ),
		tone: 'success' as const,
	},
	{ value: 'spam', label: __( 'Spam', 'pressylo' ), tone: 'danger' as const },
	{
		value: 'trash',
		label: __( 'Trash', 'pressylo' ),
		tone: 'neutral' as const,
	},
];

function CommentButtons( { comment }: { comment: Comment } ) {
	const [ kind, setKind ] = useState< 'reply' | 'edit' | null >( null );
	const approve = useChange( approveComment );
	const spam = useChange( markAsSpam );
	const trash = useChange( trashComment );
	const highlight = useChange( highlightComment );
	const { id, state, is_highlighted: isHighlighted } = comment;
	const input = { comment_id: id };
	const options = { onError: showError };
	const isPublic = state === 'approved';
	const items: MenuItem[] = [
		{
			key: 'edit',
			label: __( 'Edit', 'pressylo' ),
			icon: Pencil,
			onSelect: () => setKind( 'edit' ),
		},
		...( isPublic
			? [
					{
						key: 'highlight',
						label: isHighlighted
							? __( 'Take the mark away', 'pressylo' )
							: __( 'Choose as a good comment', 'pressylo' ),
						icon: Star,
						onSelect: () =>
							highlight.mutate(
								{
									comment_id: id,
									is_highlighted: ! isHighlighted,
								},
								options
							),
					},
					{
						key: 'open',
						label: __( 'Open on the website', 'pressylo' ),
						icon: ExternalLink,
						onSelect: () =>
							void window.open( comment.url, '_blank' ),
					},
				]
			: [] ),
		...( state === 'spam'
			? []
			: [
					{
						key: 'spam',
						label: __( 'This is spam', 'pressylo' ),
						icon: Ban,
						startsGroup: true,
						onSelect: () => spam.mutate( input, options ),
					},
				] ),
		...( state === 'trash'
			? []
			: [
					{
						key: 'trash',
						label: __( 'Move to the trash', 'pressylo' ),
						icon: Trash2,
						isDanger: true,
						onSelect: () => trash.mutate( input, options ),
					},
				] ),
	];
	return (
		<span className="flex flex-wrap items-center gap-2 @2xl:flex-nowrap">
			{ ! isPublic && (
				<Button
					kind="main"
					isPending={ approve.isPending }
					onPress={ () => approve.mutate( input, options ) }
				>
					{ __( 'Approve', 'pressylo' ) }
				</Button>
			) }
			{ ( isPublic || state === 'waiting' ) && (
				<Button
					icon={ MessageCircle }
					onPress={ () => setKind( 'reply' ) }
				>
					{ __( 'Answer', 'pressylo' ) }
				</Button>
			) }
			<Menu
				label={ __( 'More', 'pressylo' ) }
				trigger={
					<IconButton
						icon={ MoreHorizontal }
						label={ sprintf(
							/* translators: %s: name of a person. */
							__( 'More for the comment of %s', 'pressylo' ),
							comment.author_name
						) }
					/>
				}
				items={ items }
			/>
			{ kind && (
				<CommentTextDialog
					comment={ comment }
					kind={ kind }
					onClose={ () => setKind( null ) }
				/>
			) }
		</span>
	);
}

const CommentText = ( { comment }: { comment: Comment } ) => (
	<span className="grid gap-1">
		<span className="flex flex-wrap items-center gap-x-2 text-[13px] text-muted">
			<span className="font-semibold text-ink">
				{ comment.author_name || __( 'Without a name', 'pressylo' ) }
			</span>
			{ comment.is_reader && (
				<Badge>{ __( 'Has an account', 'pressylo' ) }</Badge>
			) }
			<span>{ formatTimeAgo( comment.created_at ) }</span>
			{ comment.answers_to && (
				<span>
					{ sprintf(
						/* translators: %s: name of a person. */
						__( 'answers %s', 'pressylo' ),
						comment.answers_to
					) }
				</span>
			) }
		</span>
		<span className="whitespace-pre-line wrap-anywhere">
			{ comment.text }
		</span>
	</span>
);

/** Everything can come back: spam and trash are filters of this list. */
const getBulk = (): Bulk< Comment > => ( {
	getName: ( { author_name: name } ) =>
		name || __( 'Without a name', 'pressylo' ),
	refreshes: [ 'comments' ],
	steps: [
		{
			key: 'approve',
			label: __( 'Approve', 'pressylo' ),
			icon: Check,
			fits: ( { state } ) => state !== 'approved',
			run: ( { id } ) => runAction( approveComment, { comment_id: id } ),
		},
		{
			key: 'spam',
			label: __( 'This is spam', 'pressylo' ),
			icon: Ban,
			fits: ( { state } ) => state !== 'spam',
			run: ( { id } ) => runAction( markAsSpam, { comment_id: id } ),
		},
		{
			key: 'trash',
			label: __( 'Move to the trash', 'pressylo' ),
			icon: Trash2,
			isDanger: true,
			fits: ( { state } ) => state !== 'trash',
			run: ( { id } ) => runAction( trashComment, { comment_id: id } ),
		},
	],
} );

export default function CommentsScreen() {
	const advice = useCommentAdvice();
	return (
		<ListPage
			screen="comments"
			title={ __( 'Comments', 'pressylo' ) }
			description={ __( 'What readers say below articles.', 'pressylo' ) }
			action={ listComments }
			searchLabel={ __( 'Search in comments', 'pressylo' ) }
			hiddenFilters={ [ 'article_id' ] }
			actions={ advice.button }
			bulk={ getBulk() }
			filters={ [
				{
					name: 'state',
					label: __( 'State', 'pressylo' ),
					choices: getStates().map( ( { value, label } ) => ( {
						value,
						label,
					} ) ),
				},
			] }
			columns={ [
				{
					key: 'text',
					label: __( 'Comment', 'pressylo' ),
					isTitle: true,
					render: ( comment ) => (
						<span className="grid gap-1">
							<CommentText comment={ comment } />
							{ comment.state === 'waiting' &&
								advice.getAdvice( comment.id ) }
						</span>
					),
				},
				{
					key: 'headline',
					label: __( 'Article', 'pressylo' ),
					render: ( { article_id: id, headline } ) => (
						<Link
							to={ `/articles/${ id }` }
							className="inline-flex min-h-11 items-center wrap-anywhere hover:underline"
						>
							{ headline }
						</Link>
					),
				},
				{
					key: 'state',
					label: __( 'State', 'pressylo' ),
					render: ( comment ) => {
						const state = getStates().find(
							( { value } ) => value === comment.state
						);
						return (
							<span className="flex flex-wrap gap-1">
								<Badge tone={ state?.tone ?? 'neutral' }>
									{ state?.label ?? comment.state }
								</Badge>
								{ comment.is_highlighted && (
									<Badge tone="info">
										{ __( 'Chosen', 'pressylo' ) }
									</Badge>
								) }
							</span>
						);
					},
				},
				{
					key: 'actions',
					label: __( 'Actions', 'pressylo' ),
					render: ( comment ) => (
						<CommentButtons comment={ comment } />
					),
				},
			] }
			empty={ {
				icon: MessageCircle,
				title: __( 'No comments here', 'pressylo' ),
				text: __(
					'New comments of readers appear here by themselves.',
					'pressylo'
				),
			} }
		/>
	);
}
