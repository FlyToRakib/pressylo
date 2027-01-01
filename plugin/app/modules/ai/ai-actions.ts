import { type ActionOutput, defineAction } from '@pressylo/data';

export const getAiState = defineAction( 'ai.get_ai_state', 'GET' );
export const getAiWork = defineAction( 'ai.get_ai_work', 'GET' );
export const suggestHeadlines = defineAction( 'ai.suggest_headlines', 'POST' );
export const writeStandfirst = defineAction( 'ai.write_standfirst', 'POST' );
export const summarizeArticle = defineAction( 'ai.summarize_article', 'POST' );
export const improveText = defineAction( 'ai.improve_text', 'POST' );
export const checkClaims = defineAction( 'ai.check_claims', 'POST' );
export const writeSocialTexts = defineAction( 'ai.write_social_texts', 'POST' );
export const writeNewsletterText = defineAction(
	'ai.write_newsletter_text',
	'POST'
);
export const suggestQuotes = defineAction( 'ai.suggest_quotes', 'POST' );
export const prepareArticle = defineAction( 'ai.prepare_article', 'POST' );
export const acceptSuggestions = defineAction(
	'ai.accept_suggestions',
	'POST'
);
export const undoAiChange = defineAction( 'ai.undo_ai_change', 'POST' );
export const writeArticle = defineAction( 'ai.write_article', 'POST' );
export const translateArticle = defineAction( 'ai.translate_article', 'POST' );
export const continueAiDraft = defineAction( 'ai.continue_ai_draft', 'POST' );
export const confirmAiClaim = defineAction( 'ai.confirm_ai_claim', 'POST' );
export const describeImage = defineAction( 'ai.describe_image', 'POST' );
export const transcribeMedia = defineAction( 'ai.transcribe_media', 'POST' );
export const checkComments = defineAction( 'ai.check_comments', 'POST' );
export const askAssistant = defineAction( 'ai.ask_assistant', 'POST', true );
export const listChangeRequests = defineAction(
	'ai.list_change_requests',
	'GET'
);
export const confirmChangeRequest = defineAction(
	'ai.confirm_change_request',
	'POST'
);
export const rejectChangeRequest = defineAction(
	'ai.reject_change_request',
	'POST'
);
export const listAiProviders = defineAction( 'ai.list_ai_providers', 'GET' );
export const connectAiProvider = defineAction(
	'ai.connect_ai_provider',
	'POST'
);
export const testAiProvider = defineAction( 'ai.test_ai_provider', 'POST' );
export const disconnectAiProvider = defineAction(
	'ai.disconnect_ai_provider',
	'POST'
);
export const getAiUsage = defineAction( 'ai.get_ai_usage', 'GET' );
export const getArchiveRepair = defineAction( 'ai.get_archive_repair', 'GET' );
export const startArchiveRepair = defineAction(
	'ai.start_archive_repair',
	'POST'
);
export const stopArchiveRepair = defineAction(
	'ai.stop_archive_repair',
	'POST'
);

export type AiWork = ActionOutput< 'ai.get_ai_work' >;
export type Prepared = ActionOutput< 'ai.prepare_article' >;
export type ChangeRequest = ActionOutput< 'ai.confirm_change_request' >;
export type AiServices = ActionOutput< 'ai.list_ai_providers' >;
export type Advice =
	ActionOutput< 'ai.check_comments' >[ 'comments' ][ number ];
