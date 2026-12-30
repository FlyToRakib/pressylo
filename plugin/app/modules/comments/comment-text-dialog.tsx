/**
 * Answers a comment or changes its words.
 */
import { Form } from '@pressylo/app';
import { Dialog, showMessage } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { type Comment, editComment, replyToComment } from './comment-actions';

export function CommentTextDialog( {
	comment,
	kind,
	onClose,
}: {
	comment: Comment;
	kind: 'reply' | 'edit';
	onClose: () => void;
} ) {
	const finish = ( message: string ) => () => {
		showMessage( message );
		onClose();
	};
	const shared = {
		fields: [
			{
				name: 'text',
				label: __( 'Text', 'pressylo' ),
				kind: 'long_text' as const,
				maxLength: 10000,
				isRequired: true,
			},
		],
		prepare: ( values: Record< string, unknown > ) => ( {
			comment_id: comment.id,
			text: String( values.text ),
		} ),
		onCancel: onClose,
	};
	return (
		<Dialog
			title={
				kind === 'reply'
					? __( 'Answer', 'pressylo' )
					: __( 'Edit the comment', 'pressylo' )
			}
			isOpen
			isWide
			onClose={ onClose }
		>
			{ kind === 'reply' ? (
				<>
					<blockquote className="border-s-2 border-line ps-3 wrap-anywhere text-muted">
						{ comment.text }
					</blockquote>
					<Form
						{ ...shared }
						action={ replyToComment }
						submitLabel={ __( 'Publish the answer', 'pressylo' ) }
						onFinished={ finish(
							__( 'Your answer is on the website.', 'pressylo' )
						) }
					/>
				</>
			) : (
				<Form
					{ ...shared }
					action={ editComment }
					values={ { text: comment.text } }
					submitLabel={ __( 'Save', 'pressylo' ) }
					onFinished={ finish( __( 'Saved.', 'pressylo' ) ) }
				/>
			) }
		</Dialog>
	);
}
