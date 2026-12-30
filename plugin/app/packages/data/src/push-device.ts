/**
 * Push messages on this device. The browser keeps the address, the server
 * sends to it.
 */
import { defineAction, runAction } from './client';
import { getStart } from './start';

const addDevice = defineAction( 'platform.add_staff_device', 'POST' );
const removeDevice = defineAction( 'platform.remove_staff_device', 'POST' );

/** Whose device this is and which address the server knows. It ends with the session. */
const OWNER_KEY = 'pressylo-push-owner';

export type PushState = 'unsupported' | 'needs_app' | 'blocked' | 'off' | 'on';

/** Apple shows push messages only when the Newsroom is on the home screen. */
const isAppleBrowser = () =>
	/iPhone|iPad/.test( navigator.userAgent ) &&
	! window.matchMedia( '(display-mode: standalone)' ).matches;

const readBytes = ( text: string ) =>
	Uint8Array.from(
		atob( text.replaceAll( '-', '+' ).replaceAll( '_', '/' ) ),
		( sign ) => sign.charCodeAt( 0 )
	);

const writeText = ( bytes: ArrayBuffer | null ) =>
	btoa( String.fromCharCode( ...new Uint8Array( bytes ?? [] ) ) )
		.replaceAll( '+', '-' )
		.replaceAll( '/', '_' )
		.replaceAll( '=', '' );

async function findSubscription() {
	if ( ! ( 'serviceWorker' in navigator ) ) {
		return { registration: undefined, subscription: null };
	}
	const registration = await navigator.serviceWorker.getRegistration(
		getStart().newsroom_url
	);
	return {
		registration,
		subscription:
			( await registration?.pushManager?.getSubscription() ) ?? null,
	};
}

const getOwnerNote = ( endpoint: string ) =>
	`${ getStart().account.id } ${ endpoint }`;

async function saveSubscription( subscription: PushSubscription ) {
	await runAction( addDevice, {
		endpoint: subscription.endpoint,
		key: writeText( subscription.getKey( 'p256dh' ) ),
		secret: writeText( subscription.getKey( 'auth' ) ),
	} );
	localStorage.setItem( OWNER_KEY, getOwnerNote( subscription.endpoint ) );
}

export async function getPushState(): Promise< PushState > {
	const { registration, subscription } = await findSubscription();
	if ( ! registration?.pushManager || ! ( 'Notification' in window ) ) {
		return isAppleBrowser() ? 'needs_app' : 'unsupported';
	}
	if ( Notification.permission === 'denied' ) {
		return 'blocked';
	}
	return subscription ? 'on' : 'off';
}

/**
 * Asks the person and connects the device.
 *
 * @param publicKey Key of the website.
 */
export async function switchOnPush( publicKey: string ): Promise< PushState > {
	const { registration, subscription } = await findSubscription();
	if ( ! registration ) {
		return 'unsupported';
	}
	if ( ( await Notification.requestPermission() ) !== 'granted' ) {
		return getPushState();
	}
	// An old one may belong to another key.
	await subscription?.unsubscribe();
	await saveSubscription(
		await registration.pushManager.subscribe( {
			userVisibleOnly: true,
			applicationServerKey: readBytes( publicKey ),
		} )
	);
	return 'on';
}

export async function switchOffPush(): Promise< PushState > {
	const { subscription } = await findSubscription();
	if ( subscription ) {
		await runAction( removeDevice, {
			endpoint: subscription.endpoint,
		} );
		await subscription.unsubscribe();
	}
	localStorage.removeItem( OWNER_KEY );
	return 'off';
}

/** Forgets the device when somebody signs out. The server does it itself. */
export async function forgetPushDevice() {
	const { subscription } = await findSubscription();
	await subscription?.unsubscribe();
	localStorage.removeItem( OWNER_KEY );
}

/**
 * When the app starts: messages for somebody else must not appear here, and a
 * new address of the browser must be known to the server.
 */
export async function checkPushDevice() {
	const { subscription } = await findSubscription();
	if ( ! subscription ) {
		return;
	}
	const { account } = getStart();
	const [ ownerId, endpoint ] = (
		localStorage.getItem( OWNER_KEY ) ?? ''
	).split( ' ' );
	if ( ownerId !== String( account.id ) ) {
		await forgetPushDevice();
	} else if ( endpoint !== subscription.endpoint ) {
		await saveSubscription( subscription );
	}
}
