/**
 * Tells others that somebody is writing, and tells this person who is.
 */
import { runAction, useChange } from '@pressylo/data';
import { useEffect, useState } from 'react';
import { lockArticle, releaseArticleLock } from './article-actions';

/** WordPress forgets a lock after 150 seconds. */
const INTERVAL = 60_000;

export function useArticleLock( id: number, isWanted: boolean ) {
	/** Empty when nobody else writes. */
	const [ holder, setHolder ] = useState( '' );
	const takeOver = useChange( lockArticle, {
		onFinished: () => setHolder( '' ),
	} );
	useEffect( () => {
		if ( ! isWanted ) {
			return;
		}
		const lock = () =>
			void runAction( lockArticle, { article_id: id } )
				.then( ( { is_own: isOwn, locked_by_name: name } ) =>
					setHolder( isOwn ? '' : name )
				)
				// The next turn tries again. Saving has its own check.
				.catch( () => {} );
		const release = () =>
			// Also when the window is closed. Otherwise others wait for minutes.
			void runAction(
				releaseArticleLock,
				{ article_id: id },
				{ keepalive: true }
			).catch( () => {} );
		lock();
		const timer = window.setInterval( lock, INTERVAL );
		window.addEventListener( 'pagehide', release );
		return () => {
			window.clearInterval( timer );
			window.removeEventListener( 'pagehide', release );
			release();
		};
	}, [ id, isWanted ] );
	return {
		holder,
		isPending: takeOver.isPending,
		takeOver: () => takeOver.mutate( { article_id: id, takes_over: true } ),
	};
}
