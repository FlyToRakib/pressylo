import { setRequestQuestions } from './client';
import { keepOnDevice } from './keep-on-device';
import { forgetPushDevice } from './push-device';
import { getStart } from './start';

/** Nobody waits longer for the browser. */
const MOST_WAIT = 2_000;

/**
 * Opens the sign-in page after signing out. Requests that are still on their
 * way must not ask the person to sign in again.
 */
export const leaveNewsroom = () => {
	setRequestQuestions( null );
	keepOnDevice.removeAll();
	void Promise.race( [
		forgetPushDevice().catch( () => undefined ),
		new Promise( ( resolve ) => setTimeout( resolve, MOST_WAIT ) ),
	] ).then( () => window.location.assign( getStart().sign_out_url ) );
};
