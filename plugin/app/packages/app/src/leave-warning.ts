import { useBlocker } from '@tanstack/react-router';
import { __ } from '@wordpress/i18n';
import { useReportChanges } from './newer-version';

/**
 * Asks before leaving while something is not saved.
 *
 * @param isChanged Whether there is something to lose.
 */
export const useLeaveWarning = ( isChanged: boolean ) => {
	useReportChanges( isChanged );
	useBlocker( {
		shouldBlockFn: () =>
			isChanged &&
			// The browser's own question also works when the page is closed.
			// eslint-disable-next-line no-alert
			! window.confirm(
				__( 'Leave without saving your changes?', 'pressylo' )
			),
		enableBeforeUnload: () => isChanged,
	} );
};
