/**
 * Narrow bars below the top bar. They appear only when something is unusual.
 */
import { getStart } from '@pressylo/data';
import { Button, getButtonClasses, Notice } from '@pressylo/ui';
import { Link } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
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

export function StateNotices( { version }: { version: string | undefined } ) {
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
