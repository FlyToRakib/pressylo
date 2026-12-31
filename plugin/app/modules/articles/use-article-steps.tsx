/**
 * What can be done with a whole article, in the list and in the editor.
 */
import { Question } from '@pressylo/app';
import { queryClient, useChange } from '@pressylo/data';
import { type MenuItem, showError, showMessage } from '@pressylo/ui';
import { useNavigate } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import { Copy, ExternalLink, History, Trash2, Undo2, Undo } from 'lucide-react';
import { type ReactNode, useState } from 'react';
import {
	bringBack,
	deleteArticle,
	duplicateArticle,
	restoreArticle,
	trashArticle,
	unpublishArticle,
} from './article-actions';
import { nameArticle } from './article-names';
import { isOnWebsite } from './use-draft';

interface StepArticle {
	id: number;
	version: number;
	headline: string;
	status: string;
	url: string;
}

interface Rights {
	canCreate: boolean;
	canUnpublish: boolean;
	canTrash: boolean;
	canDelete: boolean;
}

type Step = 'unpublish' | 'trash' | 'delete';

/**
 * Entries for a menu, and the question that belongs to them.
 *
 * @param rights What this person may do.
 * @param onGone Called after it is no longer where it was.
 */
export function useArticleSteps(
	rights: Rights,
	onGone: () => void = () => {}
): { getItems: ( article: StepArticle ) => MenuItem[]; question: ReactNode } {
	const navigate = useNavigate();
	const [ asked, setAsked ] = useState< {
		step: Step;
		article: StepArticle;
	} | null >( null );
	const finish = ( text: string ) => {
		setAsked( null );
		showMessage( text );
		onGone();
	};
	const duplicate = useChange( duplicateArticle, {
		onFinished: ( { id } ) => void navigate( { to: `/articles/${ id }` } ),
	} );
	const restore = useChange( restoreArticle, {
		onFinished: () =>
			finish( __( 'The article is a draft again.', 'pressylo' ) ),
	} );
	const unpublish = useChange( unpublishArticle, {
		onFinished: () =>
			finish(
				__( 'The article is no longer on the website.', 'pressylo' )
			),
	} );
	const trash = useChange( trashArticle, {
		onFinished: ( { article_id: id } ) => {
			setAsked( null );
			showMessage( __( 'The article is in the trash.', 'pressylo' ), {
				undo: () =>
					void bringBack( id ).then(
						() =>
							queryClient.invalidateQueries( {
								queryKey: [ 'articles' ],
							} ),
						showError
					),
			} );
			onGone();
		},
	} );
	const remove = useChange( deleteArticle, {
		onFinished: () =>
			finish( __( 'The article was deleted.', 'pressylo' ) ),
	} );

	const getItems = ( article: StepArticle ): MenuItem[] => {
		const reference = { article_id: article.id, version: article.version };
		if ( article.status === 'trash' ) {
			return [
				...( rights.canTrash
					? [
							{
								key: 'restore',
								label: __( 'Bring back', 'pressylo' ),
								icon: Undo2,
								onSelect: () =>
									restore.mutate( reference, {
										onError: showError,
									} ),
							},
						]
					: [] ),
				...( rights.canDelete
					? [
							{
								key: 'delete',
								label: __( 'Delete forever', 'pressylo' ),
								icon: Trash2,
								isDanger: true,
								onSelect: () =>
									setAsked( { step: 'delete', article } ),
							},
						]
					: [] ),
			];
		}
		return [
			...( article.url
				? [
						{
							key: 'website',
							label: __( 'Show on the website', 'pressylo' ),
							icon: ExternalLink,
							onSelect: () =>
								void window.open(
									article.url,
									'_blank',
									'noopener'
								),
						},
					]
				: [] ),
			{
				key: 'history',
				label: __( 'History', 'pressylo' ),
				icon: History,
				onSelect: () =>
					void navigate( {
						to: `/articles/${ article.id }/history`,
					} ),
			},
			...( rights.canCreate
				? [
						{
							key: 'duplicate',
							label: __( 'Make a copy', 'pressylo' ),
							icon: Copy,
							onSelect: () =>
								duplicate.mutate(
									{ article_id: article.id },
									{ onError: showError }
								),
						},
					]
				: [] ),
			...( rights.canUnpublish &&
			[ 'publish', 'private', 'future' ].includes( article.status )
				? [
						{
							key: 'unpublish',
							label:
								article.status === 'future'
									? __( 'Do not publish later', 'pressylo' )
									: __( 'Take off the website', 'pressylo' ),
							icon: Undo,
							startsGroup: true,
							onSelect: () =>
								setAsked( { step: 'unpublish', article } ),
						},
					]
				: [] ),
			...( rights.canTrash
				? [
						{
							key: 'trash',
							label: __( 'Move to the trash', 'pressylo' ),
							icon: Trash2,
							isDanger: true,
							startsGroup: true,
							// Only what readers would miss is worth a question.
							onSelect: () =>
								isOnWebsite( article.status )
									? setAsked( { step: 'trash', article } )
									: trash.mutate( reference, {
											onError: showError,
										} ),
						},
					]
				: [] ),
		];
	};

	if ( ! asked ) {
		return { getItems, question: null };
	}
	const { step, article } = asked;
	const reference = { article_id: article.id, version: article.version };
	const texts = {
		unpublish: [
			__( 'Take the article off the website?', 'pressylo' ),
			__( 'Take off', 'pressylo' ),
		],
		trash: [
			__( 'Move the article to the trash?', 'pressylo' ),
			__( 'Move', 'pressylo' ),
		],
		delete: [
			__( 'Delete the article forever?', 'pressylo' ),
			__( 'Delete', 'pressylo' ),
		],
	}[ step ];
	const change = { unpublish, trash, delete: remove }[ step ];
	return {
		getItems,
		question: (
			<Question
				title={ texts[ 0 ]! }
				confirmLabel={ texts[ 1 ]! }
				isPending={ change.isPending }
				error={ change.error }
				{ ...( step === 'unpublish' && {
					reasonLabel: __( 'Reason, for the history', 'pressylo' ),
				} ) }
				onConfirm={ ( reason ) => {
					if ( step === 'delete' ) {
						remove.mutate( { article_id: article.id } );
					} else if ( step === 'trash' ) {
						trash.mutate( reference );
					} else {
						unpublish.mutate( { ...reference, reason } );
					}
				} }
				onClose={ () => {
					change.reset();
					setAsked( null );
				} }
			>
				{ nameArticle( article.headline ) }
			</Question>
		),
	};
}
