/**
 * "Get notifications" and the bell beside "Follow". What a device has chosen is kept in
 * the browser, so no page has to ask the server. The browser asks its question
 * only after somebody has pressed one of these buttons.
 */
{
	const { key, worker, scope, actions, words } = window.pressyloPush;
	const STORE = 'pressylo-push';
	const DAY = 86_400_000;
	const canPush =
		'serviceWorker' in window.navigator &&
		'PushManager' in window &&
		'Notification' in window;
	const isApplePhone =
		/iPhone|iPad/.test( window.navigator.userAgent ) ||
		( window.navigator.platform === 'MacIntel' &&
			window.navigator.maxTouchPoints > 1 );

	const readChoice = () => {
		try {
			return JSON.parse( window.localStorage.getItem( STORE ) );
		} catch {
			return null;
		}
	};
	const keepChoice = ( choice ) => {
		if ( choice ) {
			window.localStorage.setItem(
				STORE,
				JSON.stringify( { ...choice, checked: Date.now() } )
			);
		} else {
			window.localStorage.removeItem( STORE );
		}
	};

	const readBytes = ( text ) =>
		Uint8Array.from(
			window.atob( text.replaceAll( '-', '+' ).replaceAll( '_', '/' ) ),
			( sign ) => sign.charCodeAt( 0 )
		);
	const writeText = ( bytes ) =>
		window
			.btoa( String.fromCharCode( ...new Uint8Array( bytes ) ) )
			.replaceAll( '+', '-' )
			.replaceAll( '/', '_' )
			.replaceAll( '=', '' );

	const send = async ( route, input ) => {
		const response = await window.fetch( `${ actions }${ route }`, {
			method: 'POST',
			// Without cookies: the server must not know who it is.
			credentials: 'omit',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify( input ),
		} );
		if ( ! response.ok ) {
			throw new Error( ( await response.json() ).message );
		}
	};

	const findSubscription = async () => {
		const registration =
			await window.navigator.serviceWorker.getRegistration( scope );
		return ( await registration?.pushManager.getSubscription() ) ?? null;
	};

	const waitUntilActive = ( registration ) =>
		new Promise( ( resolve ) => {
			const next = registration.installing ?? registration.waiting;
			if ( registration.active || ! next ) {
				resolve();
				return;
			}
			next.addEventListener( 'statechange', () => {
				if ( next.state === 'activated' ) {
					resolve();
				}
			} );
		} );

	const subscribe = async () => {
		if ( ( await window.Notification.requestPermission() ) !== 'granted' ) {
			throw new Error( words.blocked );
		}
		const registration = await window.navigator.serviceWorker.register(
			worker,
			{ scope }
		);
		await waitUntilActive( registration );
		return registration.pushManager.subscribe( {
			userVisibleOnly: true,
			applicationServerKey: readBytes( key ),
		} );
	};

	const saveChoice = async ( choice ) => {
		const subscription = ( await findSubscription() ) ?? null;
		if ( ! choice.breaking && ! choice.topics.length ) {
			if ( subscription ) {
				await send( 'unsubscribe-from-push', {
					endpoint: subscription.endpoint,
				} );
				await subscription.unsubscribe();
			}
			keepChoice( null );
			return;
		}
		const device = subscription ?? ( await subscribe() );
		await send( 'subscribe-to-push', {
			endpoint: device.endpoint,
			key: writeText( device.getKey( 'p256dh' ) ),
			secret: writeText( device.getKey( 'auth' ) ),
			wants_breaking: choice.breaking,
			topics: choice.topics,
		} );
		keepChoice( choice );
	};

	const getChoice = () => readChoice() ?? { breaking: false, topics: [] };
	const isSame = ( one, other ) =>
		one.type === other.type && one.id === other.id;
	const readBell = ( { dataset } ) => ( {
		type: dataset.pressyloBell,
		id: Number( dataset.id ),
	} );

	const bells = document.querySelectorAll( '[data-pressylo-bell]' );
	const buttons = document.querySelectorAll( '[data-pressylo-push]' );
	const firstWords = buttons[ 0 ]?.textContent.trim();
	const showBells = () => {
		const { topics } = getChoice();
		const isOn =
			canPush &&
			window.Notification.permission === 'granted' &&
			readChoice() !== null;
		for ( const button of buttons ) {
			button.classList.toggle( 'is-on', isOn );
			button.querySelector( 'span' ).textContent = isOn
				? words.button
				: firstWords;
		}
		for ( const bell of bells ) {
			const topic = readBell( bell );
			bell.setAttribute(
				'aria-pressed',
				String( topics.some( ( one ) => isSame( one, topic ) ) )
			);
		}
	};

	const dialog = document.querySelector( '.pressylo-push' );
	const message = dialog?.querySelector( '.pressylo-push-message' );
	const boxes = dialog
		? [ ...dialog.querySelectorAll( '[name="section"], [name="topic"]' ) ]
		: [];
	const breaking = dialog?.querySelector( '[name="breaking"]' );
	const end = dialog?.querySelector( '.pressylo-push-end' );

	const help = dialog?.querySelector( '.pressylo-push-help' );

	const explain = ( text ) => {
		if ( dialog ) {
			help.hidden = canPush;
			message.textContent = text;
			if ( ! dialog.open ) {
				dialog.showModal();
			}
		} else {
			window.alert( text ); // eslint-disable-line no-alert
		}
	};

	const run = async ( button, choice, done ) => {
		if ( button.getAttribute( 'aria-disabled' ) === 'true' ) {
			return;
		}
		if ( ! canPush ) {
			explain( words.iphone );
			return;
		}
		if ( window.Notification.permission === 'denied' ) {
			explain( words.blocked );
			return;
		}
		button.setAttribute( 'aria-disabled', 'true' );
		try {
			await saveChoice( choice );
			done?.();
		} catch ( { message: text } ) {
			explain( text || words.failed );
		}
		button.removeAttribute( 'aria-disabled' );
		showBells();
	};

	const openDialog = () => {
		const choice = readChoice();
		breaking.checked = choice?.breaking ?? true;
		for ( const box of boxes ) {
			box.checked = getChoice().topics.some(
				( { type, id } ) =>
					type === box.name && id === Number( box.value )
			);
		}
		end.hidden = ! choice;
		help.hidden = canPush;
		message.textContent = canPush ? '' : words.iphone;
		dialog.showModal();
	};

	// What the window does not list, e.g. an author, stays as it is.
	const readDialog = () => {
		const shown = boxes.map( ( { name, value } ) => ( {
			type: name,
			id: Number( value ),
		} ) );
		return {
			breaking: breaking.checked,
			topics: [
				...getChoice().topics.filter(
					( topic ) => ! shown.some( ( one ) => isSame( one, topic ) )
				),
				...shown.filter( ( _, place ) => boxes[ place ].checked ),
			],
		};
	};

	// An iPhone can do it only from its start screen. There, we explain it.
	if ( canPush || isApplePhone ) {
		for ( const button of buttons ) {
			button.hidden = ! dialog;
			button
				.closest( '.pressylo-push-part' )
				?.toggleAttribute( 'hidden', ! dialog );
			button.addEventListener( 'click', openDialog );
		}
		for ( const bell of bells ) {
			bell.classList.remove( 'is-waiting' );
			bell.addEventListener( 'click', () => {
				const topic = readBell( bell );
				const { breaking: isBreaking, topics } = getChoice();
				const others = topics.filter(
					( one ) => ! isSame( one, topic )
				);
				void run( bell, {
					breaking: isBreaking,
					topics:
						others.length === topics.length
							? [ ...topics, topic ]
							: others,
				} );
			} );
		}
		showBells();
	}
	if ( dialog ) {
		// Inside another window it could not be seen.
		document.body.append( dialog );
		const save = dialog.querySelector( '.pressylo-push-save' );
		save.addEventListener( 'click', () => {
			const choice = readDialog();
			const isOn = choice.breaking || choice.topics.length > 0;
			void run( save, choice, () => {
				message.textContent = isOn ? words.on : words.off;
				end.hidden = ! isOn;
			} );
		} );
		end.addEventListener( 'click', () =>
			run( end, { breaking: false, topics: [] }, () => {
				for ( const box of [ breaking, ...boxes ] ) {
					box.checked = false;
				}
				message.textContent = words.off;
				end.hidden = true;
			} )
		);
	}

	// Browsers can end or change an address by themselves.
	const choice = readChoice();
	if (
		canPush &&
		choice &&
		window.Notification.permission === 'granted' &&
		Date.now() - choice.checked > DAY
	) {
		saveChoice( choice ).catch( () => {} );
	}
}
