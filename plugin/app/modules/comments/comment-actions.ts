import { type ActionTypes, defineAction } from '@pressylo/data';

export const listComments = defineAction( 'comments.list_comments', 'GET' );
export const approveComment = defineAction(
	'comments.approve_comment',
	'POST'
);
export const markAsSpam = defineAction(
	'comments.mark_comment_as_spam',
	'POST'
);
export const trashComment = defineAction( 'comments.trash_comment', 'POST' );
export const editComment = defineAction( 'comments.edit_comment', 'POST' );
export const replyToComment = defineAction(
	'comments.reply_to_comment',
	'POST'
);
export const highlightComment = defineAction(
	'comments.highlight_comment',
	'POST'
);
export const getCommentRules = defineAction(
	'comments.get_comment_rules',
	'GET'
);
export const updateCommentRules = defineAction(
	'comments.update_comment_rules',
	'POST'
);

export type Comment = ActionTypes[ 'comments.approve_comment' ][ 'output' ];
