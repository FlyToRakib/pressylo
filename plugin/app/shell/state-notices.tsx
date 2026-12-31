/**
 * Narrow bars below the top bar. They appear only when something is unusual.
 */
import { defineAction, formatTime, getStart, useChange } from '@pressylo/data';
import {
	Button,
	getButtonClasses,
	Notice,
	showError,
	showMessage,
} from '@pressylo/ui';
import { Link } from '@tanstack/react-router';
import { __, sprintf } from '@wordpress/i18n';
import { lazy, Suspense, useSyncExternalStore } from 'react';

const CopyNotice = lazy(
	() => import( /* webpackChunkName: "copy-notice" */ './copy-notice' )
);

const watchConnection = ( listener: () => void ) => {
	window.addEventListener( 'online', listener );
	window.addEventListener( 'offline', listener );
	return () => {
		window.removeEventListener( 'online', listener );
		window.removeEventListener( 'offline', listener );
	};
};

/** From when on people are told that they will be signed out. */
const WARNING_MINUTES = 15;
const extendSession = defineAction( 'accounts.extend_own_session', 'POST' );

/** The password is asked, so it is as good as a new sign-in. */
function SessionNotice( { seconds }: { seconds: number } ) {
	const extend = useChange( extendSession, {
		refreshes: [ 'platform' ],
		onFinished: () =>
			showMessage( __( 'You stay signed in.', 'pressylo' ) ),
	} );
	return (
		<Notice
			tone="warning"
			action={
				<Button
					isPending={ extend.isPending }
					onPress={ () =>
						extend.mutate( {}, { onError: showError } )
					}
				>
					{ __( 'Stay signed in', 'pressylo' ) }
				</Button>
			}
		>
			{ sprintf(
				/* translators: %s: time of the day. */
				__( 'You are signed out at %s.', 'pressylo' ),
				formatTime(
					new Date( Date.now() + seconds * 1000 ).toISOString()
				)
			) }
		</Notice>
	);
}

export function StateNotices( {
	version,
	sessionSeconds = 0,
}: {
	version: string | undefined;
	/** How long the session still lasts. */
	sessionSeconds: number | undefined;
} ) {
	const start = getStart();
	const isOnline = useSyncExternalStore(
		watchConnection,
		() => navigator.onLine
	);
	return (
		<section
			aria-label={ __( 'State of the Newsroom', 'pressylo' ) }
			className="grid gap-2 px-4 not-empty:pt-3 md:px-6 empty:hidden"
		>
			<Suspense>{ start.is_copy && <CopyNotice /> }</Suspense>
			{ ! isOnline && (
				<Notice tone="warning">
					{ __(
						'You are offline. Nothing can be saved until there is a connection.',
						'pressylo'
					) }
				</Notice>
			) }
			{ sessionSeconds > 0 && sessionSeconds < WARNING_MINUTES * 60 && (
				<SessionNotice seconds={ sessionSeconds } />
			) }
			{ start.account.must_set_up_second_step && (
				<Notice
					tone="warning"
					action={
						<Link
							to="/my-account/security"
							className={ getButtonClasses() }
						>
							{ __( 'Set it up', 'pressylo' ) }
						</Link>
					}
				>
					{ __(
						'Your role needs a second step at sign-in. Please set it up now.',
						'pressylo'
					) }
				</Notice>
			) }
			{ version && version !== start.version && (
				<Notice
					action={
						<Button onPress={ () => window.location.reload() }>
							{ __( 'Load it now', 'pressylo' ) }
						</Button>
					}
				>
					{ __(
						'A new version of the Newsroom is ready.',
						'pressylo'
					) }
				</Notice>
			) }
		</section>
	);
}
