/**
 * What colleagues say about an article. Readers never see it.
 */
import { ColleagueChoice, type Found } from '@pressylo/app';
import {
	type ActionOutput,
	formatTimeAgo,
	useAction,
	useChange,
} from '@pressylo/data';
import {
	Avatar,
	Button,
	Checkbox,
	Notice,
	showError,
	Skeleton,
	TextField,
} from '@pressylo/ui';
import { __, sprintf } from '@wordpress/i18n';
import { useState } from 'react';
import {
	createEditorialComment,
	listEditorialComments,
	resolveEditorialComment,
} from './workflow-actions';

type Comment =
	ActionOutput< 'workflow.list_editorial_comments' >[ 'items' ][ number ];

const LONGEST_QUOTE = 500;

function CommentForm( {
	articleId,
	parentId = 0,
	quote = '',
	onFinished,
}: {
	articleId: number;
	parentId?: number;
	/** Words of the paragraph that is chosen in the text. */
	quote?: string;
	onFinished?: () => void;
} ) {
	const [ body, setBody ] = useState( '' );
	const [ people, setPeople ] = useState< Found[] >( [] );
	const [ isAboutQuote, setAboutQuote ] = useState( true );
	const create = useChange( createEditorialComment, {
		onFinished: () => {
			setBody( '' );
			setPeople( [] );
			onFinished?.();
		},
	} );
	return (
		<div className="grid gap-3">
			{ quote && (
				<Checkbox
					isSelected={ isAboutQuote }
					onChange={ setAboutQuote }
				>
					{ __( 'About the chosen paragraph', 'pressylo' ) }
					<small className="line-clamp-2 text-muted">{ quote }</small>
				</Checkbox>
			) }
			<TextField
				label={
					parentId
						? __( 'Answer', 'pressylo' )
						: __( 'New comment', 'pressylo' )
				}
				value={ body }
				onChange={ setBody }
				rows={ 3 }
				maxLength={ 5000 }
			/>
			{ body.trim() && (
				<ColleagueChoice
					label={ __( 'Tell these people', 'pressylo' ) }
					chosen={ people }
					onChange={ setPeople }
					most={ 20 }
				/>
			) }
			<div>
				<Button
					isPending={ create.isPending }
					isDisabled={ ! body.trim() }
					onPress={ () =>
						create.mutate(
							{
								article_id: articleId,
								body,
								quote: isAboutQuote ? quote : '',
								parent_id: parentId,
								mentioned_user_ids: people.map(
									( { id } ) => id
								),
							},
							{ onError: showError }
						)
					}
				>
					{ __( 'Send', 'pressylo' ) }
				</Button>
			</div>
		</div>
	);
}

const Words = ( { comment }: { comment: Comment } ) => (
	<div className="grid gap-1">
		<div className="flex items-center gap-2">
			<Avatar name={ comment.user_name } />
			<div className="min-w-0">
				<p className="font-semibold">{ comment.user_name }</p>
				<p className="text-[13px] text-muted">
					{ formatTimeAgo( comment.created_at ) }
				</p>
			</div>
		</div>
		<p className="break-words whitespace-pre-wrap">{ comment.body }</p>
		{ comment.mentioned_names.length > 0 && (
			<p className="text-[13px] text-muted">
				{ sprintf(
					/* translators: %s: names of people. */
					__( 'For: %s', 'pressylo' ),
					comment.mentioned_names.join( ', ' )
				) }
			</p>
		) }
	</div>
);

function Thread( {
	articleId,
	comment,
	answers,
}: {
	articleId: number;
	comment: Comment;
	answers: Comment[];
} ) {
	const [ isAnswering, setAnswering ] = useState( false );
	const resolve = useChange( resolveEditorialComment );
	return (
		<li className="grid gap-3 border-t border-line pt-4">
			{ comment.quote && (
				<blockquote className="line-clamp-3 border-s-2 border-line-strong ps-3 text-[13px] text-muted">
					{ comment.quote }
				</blockquote>
			) }
			<Words comment={ comment } />
			{ answers.length > 0 && (
				<ul className="grid gap-3 border-s border-line ps-3">
					{ answers.map( ( answer ) => (
						<li key={ answer.id }>
							<Words comment={ answer } />
						</li>
					) ) }
				</ul>
			) }
			{ isAnswering ? (
				<CommentForm
					articleId={ articleId }
					parentId={ comment.id }
					onFinished={ () => setAnswering( false ) }
				/>
			) : (
				<div className="flex flex-wrap gap-2">
					<Button onPress={ () => setAnswering( true ) }>
						{ __( 'Answer', 'pressylo' ) }
					</Button>
					<Button
						kind="quiet"
						isPending={ resolve.isPending }
						onPress={ () =>
							resolve.mutate(
								{
									comment_id: comment.id,
									version: comment.version,
									is_resolved: ! comment.is_resolved,
								},
								{ onError: showError }
							)
						}
					>
						{ comment.is_resolved
							? __( 'Open again', 'pressylo' )
							: __( 'Done', 'pressylo' ) }
					</Button>
				</div>
			) }
		</li>
	);
}

export function EditorialCommentList( {
	articleId,
	quote,
}: {
	articleId: number;
	/** Words of the paragraph that is chosen in the text. */
	quote: string;
} ) {
	const { data, error } = useAction(
		listEditorialComments,
		{ article_id: articleId },
		{ interval: 30_000 }
	);
	if ( ! data ) {
		return error ? (
			<Notice tone="danger">{ error.message }</Notice>
		) : (
			<Skeleton lines={ 3 } />
		);
	}
	const threads = data.items.filter( ( { parent_id: id } ) => ! id );
	const show = ( isResolved: boolean ) =>
		threads
			.filter( ( comment ) => comment.is_resolved === isResolved )
			.map( ( comment ) => (
				<Thread
					key={ comment.id }
					articleId={ articleId }
					comment={ comment }
					answers={ data.items.filter(
						( { parent_id: id } ) => id === comment.id
					) }
				/>
			) );
	const done = show( true );
	return (
		<div className="grid gap-4 p-4">
			<CommentForm
				articleId={ articleId }
				quote={ quote.slice( 0, LONGEST_QUOTE ) }
			/>
			<ul className="grid gap-4">{ show( false ) }</ul>
			{ done.length > 0 && (
				<details>
					<summary className="flex min-h-11 cursor-pointer items-center text-accent-text underline md:min-h-8">
						{ sprintf(
							/* translators: %d: number of comments. */
							__( 'Done (%d)', 'pressylo' ),
							done.length
						) }
					</summary>
					<ul className="grid gap-4 pt-2">{ done }</ul>
				</details>
			) }
		</div>
	);
}
