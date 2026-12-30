/**
 * Waiting for an answer of AI, and what can be done with it.
 */
import { Button, Notice, showMessage, Skeleton } from '@pressylo/ui';
import { __, sprintf } from '@wordpress/i18n';
import { Copy } from 'lucide-react';
import type { ReactNode } from 'react';

export function Answer( {
	question,
	children,
}: {
	question: { isPending: boolean; error: Error | null; ask: () => void };
	/** Only drawn when the answer is there. */
	children: ReactNode;
} ) {
	if ( question.error ) {
		return (
			<Notice
				tone="danger"
				action={
					<Button onPress={ question.ask }>
						{ __( 'Try again', 'pressylo' ) }
					</Button>
				}
			>
				{ question.error.message }
			</Notice>
		);
	}
	if ( question.isPending || ! children ) {
		return (
			<div role="status">
				<p className="mb-3 text-muted">
					{ __( 'AI is working…', 'pressylo' ) }
				</p>
				<Skeleton lines={ 3 } />
			</div>
		);
	}
	return children;
}

/** For places where Pressylo does not write itself. */
export const CopyButton = ( {
	text,
	name,
}: {
	text: string;
	/** What is copied, for people who hear the page. */
	name: string;
} ) => (
	<Button
		icon={ Copy }
		aria-label={ sprintf(
			/* translators: %s: what is copied. */
			__( 'Copy: %s', 'pressylo' ),
			name
		) }
		onPress={ () =>
			void navigator.clipboard
				.writeText( text )
				.then( () => showMessage( __( 'Copied.', 'pressylo' ) ) )
		}
	>
		{ __( 'Copy', 'pressylo' ) }
	</Button>
);
