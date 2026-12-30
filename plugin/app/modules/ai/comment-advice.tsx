/**
 * What AI thinks about comments that wait. A person decides.
 */
import { runAction, useChange } from '@pressylo/data';
import { Badge, Button, showError, type Tone } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { WandSparkles } from 'lucide-react';
import { useState } from 'react';
import { listComments } from '../comments/comment-actions';
import { type Advice, checkComments } from './ai-actions';
import { useAi } from './use-ai';

/** So many comments are read at once. */
const MOST = 20;

const getWords = (): Record< Advice[ 'advice' ], [ string, Tone ] > => ( {
	publish: [ __( 'AI: publish', 'pressylo' ), 'success' ],
	look: [ __( 'AI: look closely', 'pressylo' ), 'warning' ],
	refuse: [ __( 'AI: refuse', 'pressylo' ), 'danger' ],
} );

export function useCommentAdvice() {
	const ai = useAi();
	const [ known, setKnown ] = useState< Record< number, Advice > >( {} );
	const [ isReading, setReading ] = useState( false );
	const check = useChange( checkComments, {
		onFinished: ( { comments } ) =>
			setKnown( ( old ) => ( {
				...old,
				...Object.fromEntries(
					comments.map( ( one ) => [ one.comment_id, one ] )
				),
			} ) ),
	} );
	const ask = async () => {
		setReading( true );
		try {
			const { items } = await runAction( listComments, {
				filter: { state: 'waiting' },
			} );
			const ids = items
				.map( ( { id } ) => id )
				.filter( ( id ) => ! known[ id ] )
				.slice( 0, MOST );
			if ( ids.length ) {
				check.mutate( { comment_ids: ids }, { onError: showError } );
			}
		} catch ( error ) {
			showError( error );
		}
		setReading( false );
	};
	return {
		button: ai.canDo( 'comments' ) && (
			<Button
				icon={ WandSparkles }
				isPending={ isReading || check.isPending }
				onPress={ () => void ask() }
			>
				{ __( 'Ask AI about waiting ones', 'pressylo' ) }
			</Button>
		),
		getAdvice: ( id: number ) => {
			const advice = known[ id ];
			if ( ! advice ) {
				return null;
			}
			const [ label, tone ] = getWords()[ advice.advice ];
			return (
				<span className="flex flex-wrap items-center gap-2 text-[13px]">
					<Badge tone={ tone }>{ label }</Badge>
					<span className="text-muted">{ advice.reason }</span>
				</span>
			);
		},
	};
}
