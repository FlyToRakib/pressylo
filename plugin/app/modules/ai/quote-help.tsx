/**
 * Finds quotes for a photocard.
 */
import { type ActionOutput, useChange } from '@pressylo/data';
import { Button, showError } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { WandSparkles } from 'lucide-react';
import { suggestQuotes } from './ai-actions';
import { useAi } from './use-ai';

export type Quote = ActionOutput< 'ai.suggest_quotes' >[ 'quotes' ][ number ];

export function QuoteHelp( {
	articleId,
	onChoose,
}: {
	articleId: number;
	onChoose: ( quote: Quote ) => void;
} ) {
	const find = useChange( suggestQuotes );
	if ( ! useAi().canDo( 'writing_help' ) ) {
		return null;
	}
	return (
		<div className="grid gap-2">
			<Button
				icon={ WandSparkles }
				className="justify-self-start"
				isPending={ find.isPending }
				onPress={ () =>
					find.mutate(
						{ article_id: articleId },
						{ onError: showError }
					)
				}
			>
				{ __( 'Find the best quotes', 'pressylo' ) }
			</Button>
			{ find.data?.quotes.map( ( quote ) => (
				<button
					key={ quote.text }
					type="button"
					className="grid min-h-11 gap-0.5 rounded-md border border-line bg-card p-3 text-start hover:border-accent"
					onClick={ () => onChoose( quote ) }
				>
					<q className="wrap-anywhere">{ quote.text }</q>
					<span className="text-[13px] text-muted">
						{ quote.name }
					</span>
				</button>
			) ) }
			{ find.data?.quotes.length === 0 && (
				<p className="text-muted">
					{ __( 'Nobody is quoted in this article.', 'pressylo' ) }
				</p>
			) }
		</div>
	);
}
