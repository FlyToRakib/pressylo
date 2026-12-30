/**
 * Sends the forms of the website. A page can come from a cache, so the token
 * is asked for when somebody begins to write.
 */
{
	const { url, failed, tooLarge } = window.pressyloForms;
	const tokens = new WeakMap();

	const send = async ( action, input, { nonce, method = 'POST' } = {} ) => {
		const address = new URL( url );
		const route = action.replace( '.', '/' ).replaceAll( '_', '-' );
		if ( address.searchParams.has( 'rest_route' ) ) {
			address.searchParams.set(
				'rest_route',
				address.searchParams.get( 'rest_route' ) + route
			);
		} else {
			address.pathname += route;
		}
		if ( method === 'GET' ) {
			for ( const [ name, value ] of Object.entries( input ) ) {
				address.searchParams.set( name, value );
			}
		}
		const response = await window.fetch( address, {
			method,
			credentials: 'same-origin',
			headers: {
				...( method === 'POST' && {
					'Content-Type': 'application/json',
				} ),
				...( nonce && { 'X-WP-Nonce': nonce } ),
			},
			body: method === 'POST' ? JSON.stringify( input ) : undefined,
		} );
		const answer = await response.json();
		if ( ! response.ok ) {
			throw Object.assign( new Error( answer.message ), {
				fields: answer.field_errors ?? {},
			} );
		}
		return answer;
	};

	const askForToken = ( form ) => {
		if ( form.dataset.form && ! tokens.has( form ) ) {
			const request = send(
				'platform.start_public_form',
				{ form: form.dataset.form },
				{ method: 'GET' }
			);
			request.catch( () => tokens.delete( form ) );
			tokens.set( form, request );
		}
		return tokens.get( form );
	};

	// A file travels as text inside of the message.
	const readFile = ( file ) =>
		new Promise( ( resolve, reject ) => {
			const reader = new window.FileReader();
			reader.addEventListener( 'load', () =>
				resolve( {
					name: file.name,
					content: reader.result.split( ',' )[ 1 ] ?? '',
				} )
			);
			reader.addEventListener( 'error', () => reject( reader.error ) );
			reader.readAsDataURL( file );
		} );

	const readInput = async ( form ) => {
		const input = {};
		for ( const field of form.elements ) {
			const { name, type, value, checked } = field;
			if ( ! name || field.tagName === 'FIELDSET' ) {
				continue;
			}
			if ( type === 'file' ) {
				const files = [ ...field.files ];
				const size = files.reduce(
					( sum, file ) => sum + file.size,
					0
				);
				if ( size > Number( field.dataset.most ) ) {
					throw Object.assign( new Error( tooLarge ), {
						fields: { [ name ]: tooLarge },
					} );
				}
				input[ name ] = await Promise.all( files.map( readFile ) );
			} else if ( 'flag' in field.dataset ) {
				input[ name ] = checked;
			} else if ( type === 'checkbox' ) {
				input[ name ] ??= [];
				if ( checked ) {
					input[ name ].push( value );
				}
			} else if ( type !== 'radio' || checked ) {
				input[ name ] = value;
			}
		}
		return input;
	};

	// Shows what is wrong beside each field, and moves to the first one.
	const showErrors = ( form, fields ) => {
		let first = null;
		for ( const place of form.querySelectorAll( '[data-field]' ) ) {
			const text = fields[ place.dataset.field ] ?? '';
			const error = place.querySelector( '.pressylo-form-error' );
			const control = place.querySelector( 'input, textarea' );
			error.textContent = text;
			error.hidden = ! text;
			control.toggleAttribute( 'aria-invalid', Boolean( text ) );
			first ??= text ? control : null;
		}
		first?.focus();
		return Boolean( first );
	};

	const submit = async ( form ) => {
		const { action, form: name, done, nonce } = form.dataset;
		const button = form.querySelector( '[type="submit"]' );
		if ( button.getAttribute( 'aria-disabled' ) === 'true' ) {
			return;
		}
		const message = form.querySelector( '.pressylo-form-message' );
		button.setAttribute( 'aria-disabled', 'true' );
		message.textContent = '';
		showErrors( form, {} );
		try {
			const input = await readInput( form );
			if ( name ) {
				Object.assign( input, await askForToken( form ) );
			}
			const answer = await send( action, input, { nonce } );
			form.classList.add( 'is-done' );
			message.textContent = done;
			form.dispatchEvent(
				new window.CustomEvent( 'pressylo-sent', {
					bubbles: true,
					detail: answer,
				} )
			);
		} catch ( { message: text, fields } ) {
			if ( ! fields || ! showErrors( form, fields ) ) {
				message.textContent = fields && text ? text : failed;
			}
		}
		button.removeAttribute( 'aria-disabled' );
	};

	for ( const form of document.querySelectorAll( '.pressylo-form' ) ) {
		form.addEventListener( 'focusin', () => askForToken( form ), {
			once: true,
		} );
		form.addEventListener( 'submit', ( event ) => {
			event.preventDefault();
			void submit( form );
		} );
		// A secret in a link stands behind "#", so no server ever logs it.
		const token = form.querySelector(
			'input[type="hidden"][name="token"]'
		);
		if ( token ) {
			token.value =
				new URLSearchParams( window.location.hash.slice( 1 ) ).get(
					'token'
				) ?? '';
		}
	}

	for ( const button of document.querySelectorAll(
		'[data-pressylo-download]'
	) ) {
		button.addEventListener( 'click', async () => {
			const { pressyloDownload: action, nonce } = button.dataset;
			try {
				const data = await send( action, {}, { nonce, method: 'GET' } );
				const link = document.createElement( 'a' );
				link.href = URL.createObjectURL(
					new window.Blob( [ JSON.stringify( data, null, 2 ) ], {
						type: 'application/json',
					} )
				);
				link.download = 'my-data.json';
				link.click();
				URL.revokeObjectURL( link.href );
			} catch ( { message } ) {
				window.alert( message || failed ); // eslint-disable-line no-alert
			}
		} );
	}
}
