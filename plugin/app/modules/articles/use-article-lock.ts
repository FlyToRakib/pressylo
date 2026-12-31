/**
 * Tells others that somebody is writing, and tells this person who is.
 */
import { runAction, useChange } from '@pressylo/data';
import { useCallback, useEffect, useState } from 'react';
import { lockArticle, releaseArticleLock } from './article-actions';

/** WordPress forgets a lock after 150 seconds. */
const INTERVAL = 60_000;

/** Whoever waits for a colleague can begin soon after that person has left. */
const INTERVAL_WAITING = 15_000;

/** Taking and giving back never overtake each other. */
let last: Promise< unknown > = Promise.resolve();

export function useArticleLock( id: number, isWanted: boolean ) {
	/** Empty when nobody else writes. */
	const [ holder, setHolder ] = useState( '' );
	const takeOver = useChange( lockArticle, {
		onFinished: () => setHolder( '' ),
	} );
	const lock = useCallback( () => {
		last = last
			.then( () => runAction( lockArticle, { article_id: id } ) )
			.then( ( { is_own: isOwn, locked_by_name: name } ) =>
				setHolder( isOwn ? '' : name )
			)
			// The next turn tries again. Saving has its own check.
			.catch( () => {} );
	}, [ id ] );
	useEffect( () => {
		if ( ! isWanted ) {
			return;
		}
		const release = () =>
			// Also when the window is closed. Otherwise others wait for minutes.
			runAction(
				releaseArticleLock,
				{ article_id: id },
				{ keepalive: true }
			).catch( () => {} );
		lock();
		window.addEventListener( 'pagehide', release );
		return () => {
			window.removeEventListener( 'pagehide', release );
			last = last.then( release );
		};
	}, [ id, isWanted, lock ] );
	const interval = holder ? INTERVAL_WAITING : INTERVAL;
	useEffect( () => {
		if ( ! isWanted ) {
			return;
		}
		const timer = window.setInterval( lock, interval );
		return () => window.clearInterval( timer );
	}, [ isWanted, lock, interval ] );
	return {
		holder,
		isPending: takeOver.isPending,
		takeOver: () => takeOver.mutate( { article_id: id, takes_over: true } ),
	};
}
