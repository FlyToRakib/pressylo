import {
	type ActionInput,
	type ActionName,
	type ActionReference,
	can,
	isModuleOn,
	useAction,
	useChange,
} from '@pressylo/data';
import { useEffect } from 'react';
import { getAiState } from './ai-actions';

/** What the owner lets AI do. */
export type AiTask =
	| 'writing_help'
	| 'whole_article'
	| 'translation'
	| 'claim_check'
	| 'preparation'
	| 'seo_repair'
	| 'channel_texts'
	| 'media'
	| 'comments'
	| 'assistant';

/** What AI can do for this person now. Nothing until the server has answered. */
export function useAi() {
	const { data } = useAction(
		getAiState,
		{},
		{ isEnabled: isModuleOn( 'ai' ) && can( 'use_ai' ) }
	);
	return {
		isKnown: Boolean( data ),
		isConnected: Boolean( data?.is_connected ),
		canDo: ( task: AiTask ) =>
			Boolean( data?.is_connected && data.tasks.includes( task ) ),
		canSearchWeb: Boolean( data?.can_search_web ),
		canTranscribe: Boolean( data?.can_transcribe ),
		articleCost: data?.article_cost ?? null,
		canUseTools: Boolean( data?.can_use_tools ),
	};
}

/**
 * Asks as soon as the part is on the screen, and again when wanted.
 *
 * @param action A question to AI.
 * @param input  What it needs.
 */
export function useAnswer< Name extends ActionName >(
	action: ActionReference< Name >,
	input: ActionInput< Name >
) {
	const question = useChange( action );
	const ask = () => question.mutate( input );
	// eslint-disable-next-line react-hooks/exhaustive-deps -- Each question costs money, so it is asked once.
	useEffect( ask, [] );
	return { ...question, ask };
}
