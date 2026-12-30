import { type ActionOutput, defineAction } from '@pressylo/data';

export const listInboxItems = defineAction(
	'workflow.list_inbox_items',
	'GET'
);
export const getWorkflowBoard = defineAction(
	'workflow.get_workflow_board',
	'GET'
);
export const getArticleProgress = defineAction(
	'workflow.get_article_progress',
	'GET'
);
export const sendToStage = defineAction( 'workflow.send_to_stage', 'POST' );
export const returnArticle = defineAction( 'workflow.return_article', 'POST' );
export const spikeArticle = defineAction( 'workflow.spike_article', 'POST' );
export const checkChecklistItem = defineAction(
	'workflow.check_checklist_item',
	'POST'
);
export const listEditorialComments = defineAction(
	'workflow.list_editorial_comments',
	'GET'
);
export const createEditorialComment = defineAction(
	'workflow.create_editorial_comment',
	'POST'
);
export const resolveEditorialComment = defineAction(
	'workflow.resolve_editorial_comment',
	'POST'
);
export const getPendingEdit = defineAction(
	'workflow.get_pending_edit',
	'GET'
);
export const submitPendingEdit = defineAction(
	'workflow.submit_pending_edit',
	'POST'
);
export const approvePendingEdit = defineAction(
	'workflow.approve_pending_edit',
	'POST'
);
export const rejectPendingEdit = defineAction(
	'workflow.reject_pending_edit',
	'POST'
);
export const listWorkflows = defineAction( 'workflow.list_workflows', 'GET' );
export const updateWorkflow = defineAction(
	'workflow.update_workflow',
	'POST'
);

export type Progress = ActionOutput< 'workflow.get_article_progress' >;
export type InboxGroup =
	ActionOutput< 'workflow.list_inbox_items' >[ 'groups' ][ number ];
export type BoardColumn =
	ActionOutput< 'workflow.get_workflow_board' >[ 'columns' ][ number ];
export type BoardCard = BoardColumn[ 'items' ][ number ];
export type WorkflowChoice =
	ActionOutput< 'workflow.list_workflows' >[ 'workflows' ][ number ];
export type WorkflowRule =
	ActionOutput< 'workflow.list_workflows' >[ 'rules' ][ number ];
export type WorkflowStage = WorkflowChoice[ 'stages' ][ number ];
