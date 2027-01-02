/**
 * Keeps what somebody writes, and brings it to the server.
 *
 * A draft is saved by itself, some seconds after each change. The text of a
 * published article is only put aside, until somebody presses "Update".
 */
import { ActionError, queryClient, runAction } from '@pressylo/data';
import { useBlocker } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import { useCallback, useEffect, useRef, useState } from 'react';
import {
	type Article,
	type ArticleChanges,
	autosaveArticle,
	getArticle,
	updateArticle,
} from './article-actions';
import { forgetKeptText, keepText } from './kept-text';

const WAIT = 3_000;
const WAIT_OFFLINE = 10_000;
const TEXT_FIELDS = [ 'headline', 'standfirst', 'content' ];

export type SavingState =
	| 'saved'
	/** Waits for the clock, or for "Update". */
	| 'changed'
	| 'saving'
	| 'offline'
	| 'conflict'
	| 'refused';

/** The text is written as code only when it is sent. */
type Waiting = Omit< ArticleChanges, 'content' > & {
	content?: () => string;
};

export const isOnWebsite = ( status: string ) =>
	[ 'publish', 'private', 'future' ].includes( status );

/**
 * What somebody writes.
 *
 * @param first        The article as it was opened.
 * @param canWrite     Whether it can be changed.
 * @param isSuggesting Nothing is saved: an editor decides about it later.
 */
export function useDraft(
	first: Article,
	canWrite: boolean,
	isSuggesting = false
) {
	const [ article, setArticle ] = useState( first );
	const [ state, setState ] = useState< SavingState >( 'saved' );
	const [ error, setError ] = useState< Error | null >( null );
	const waiting = useRef< Waiting >( {} );
	const version = useRef( first.version );
	const status = useRef( first.status );
	const timer = useRef( 0 );
	/** Whether the server does not have the newest text yet. */
	const isUnsent = useRef( false );
	/** One request after the other. */
	const queue = useRef< Promise< unknown > >( Promise.resolve() );

	/** What is sent, and what remains when it changes in the meantime. */
	const take = ( names: string[] ) => {
		const taken = { ...waiting.current };
		const changes: Record< string, unknown > = {};
		for ( const [ name, value ] of Object.entries( taken ) ) {
			if ( names.includes( name ) ) {
				changes[ name ] = typeof value === 'function' ? value() : value;
			}
		}
		return {
			changes: changes as ArticleChanges,
			settle: () => {
				for ( const name of names as Array< keyof Waiting > ) {
					if ( waiting.current[ name ] === taken[ name ] ) {
						delete waiting.current[ name ];
					}
				}
			},
		};
	};

	/** When the connection is gone, or the page is closed too early. */
	const keepHere = () => {
		if ( canWrite && isUnsent.current ) {
			keepText( first.id, take( TEXT_FIELDS ).changes );
		}
	};

	const refuse = ( problem: unknown ) => {
		isUnsent.current = true;
		keepHere();
		const isKnown = problem instanceof ActionError;
		setError( problem as Error );
		if ( isKnown && problem.code === 'edit_conflict' ) {
			setState( 'conflict' );
		} else if ( isKnown && problem.isOffline ) {
			setState( 'offline' );
			startTimer( WAIT_OFFLINE );
		} else {
			setState( 'refused' );
		}
	};

	/**
	 * Sends everything that waits.
	 *
	 * @param isByHand Makes a version, and changes the website.
	 * @return Whether nothing is left behind.
	 */
	const save = useCallback( ( isByHand: boolean ) => {
		if ( isSuggesting ) {
			return Promise.resolve( true );
		}
		window.clearTimeout( timer.current );
		const work = async () => {
			const isPublic = isOnWebsite( status.current );
			const names = Object.keys( waiting.current ).filter(
				( name ) =>
					isByHand || ! isPublic || TEXT_FIELDS.includes( name )
			);
			if ( ! names.length ) {
				return true;
			}
			const { changes, settle } = take( names );
			const reference = {
				article_id: first.id,
				version: version.current,
			};
			setState( 'saving' );
			setError( null );
			isUnsent.current = false;
			try {
				if ( isByHand ) {
					const saved = await runAction( updateArticle, {
						...reference,
						...changes,
					} );
					version.current = saved.version;
					setArticle( saved );
				} else {
					const answer = await runAction( autosaveArticle, {
						...reference,
						...changes,
					} );
					version.current = answer.version;
					if ( ! isPublic && changes.headline !== undefined ) {
						const { headline } = changes;
						setArticle( ( old ) => ( { ...old, headline } ) );
					}
				}
			} catch ( problem ) {
				refuse( problem );
				return false;
			}
			if ( isByHand || ! isPublic ) {
				settle();
			}
			if ( ! isUnsent.current ) {
				forgetKeptText( first.id );
			}
			const isDone = ! Object.keys( waiting.current ).length;
			setState( isDone ? 'saved' : 'changed' );
			return isDone;
		};
		const result = queue.current.then( work );
		queue.current = result;
		return result;
		// eslint-disable-next-line react-hooks/exhaustive-deps -- Everything else is remembered in references.
	}, [] );

	const startTimer = ( wait: number ) => {
		window.clearTimeout( timer.current );
		timer.current = window.setTimeout( () => void save( false ), wait );
	};

	const change = useCallback(
		( changes: Waiting ) => {
			Object.assign( waiting.current, changes );
			isUnsent.current ||= TEXT_FIELDS.some(
				( name ) => name in changes
			);
			setState( ( old ) => ( old === 'conflict' ? old : 'changed' ) );
			if ( ! isSuggesting ) {
				startTimer( WAIT );
			}
		},
		// eslint-disable-next-line react-hooks/exhaustive-deps -- As above.
		[]
	);

	/** Takes the answer of publishing and the like. */
	const accept = ( saved: Article ) => {
		version.current = saved.version;
		status.current = saved.status;
		setArticle( saved );
		setState( Object.keys( waiting.current ).length ? 'changed' : 'saved' );
	};

	/** Reads what was saved by itself. Only the version is known of that. */
	const refresh = useCallback( async () => {
		const saved = await runAction( getArticle, { article_id: first.id } );
		if ( saved.version === version.current ) {
			setArticle( saved );
		}
		// eslint-disable-next-line react-hooks/exhaustive-deps -- As above.
	}, [] );

	useEffect(
		() => () => {
			window.clearTimeout( timer.current );
			// Lists and the history show the new state.
			void queryClient.invalidateQueries( { queryKey: [ 'articles' ] } );
		},
		[]
	);

	useEffect( () => {
		window.addEventListener( 'pagehide', keepHere );
		return () => window.removeEventListener( 'pagehide', keepHere );
		// eslint-disable-next-line react-hooks/exhaustive-deps -- As above.
	}, [] );

	const hasWork = () => canWrite && Object.keys( waiting.current ).length > 0;
	useBlocker( {
		shouldBlockFn: async () => {
			if ( ! hasWork() ) {
				return false;
			}
			if ( ! isOnWebsite( status.current ) && ( await save( false ) ) ) {
				return false;
			}
			// The browser's own question also works when the page is closed.
			// eslint-disable-next-line no-alert
			return ! window.confirm(
				__( 'Leave without saving your changes?', 'pressylo' )
			);
		},
		enableBeforeUnload: hasWork,
	} );

	return {
		article,
		state,
		error,
		errors: error instanceof ActionError ? error.fields : {},
		change,
		save,
		accept,
		refresh,
		/** For actions that need the newest version. */
		getReference: () => ( {
			article_id: first.id,
			version: version.current,
		} ),
		/** Everything that is different and not saved. */
		getChanges: () => take( TEXT_FIELDS ).changes,
		/** What was written is somewhere else now. */
		forget: () => {
			waiting.current = {};
			isUnsent.current = false;
			forgetKeptText( first.id );
			setState( 'saved' );
		},
		/** Goes on with the own text after somebody else has saved. */
		keepOwn: () => {
			if ( error instanceof ActionError ) {
				version.current = Number( error.details.current_version );
			}
			setState( 'changed' );
			void save( ! isOnWebsite( status.current ) );
		},
	};
}

export type Draft = ReturnType< typeof useDraft >;
