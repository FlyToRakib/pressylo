/**
 * Keys for people who work without a mouse. A key alone works only while
 * nobody is typing.
 */
import { canOpen, commands } from '@pressylo/app';
import { useNavigate } from '@tanstack/react-router';
import { useEffect } from 'react';
import type { Layer } from './frame';

// The text of an article is in a frame. The block editor passes its keys on.
const isTyping = ( target: EventTarget | null ) =>
	target instanceof HTMLElement &&
	( target.isContentEditable ||
		/^(INPUT|TEXTAREA|SELECT|IFRAME)$/.test( target.tagName ) );

const WAIT = 1500;

export const getNewCommands = () =>
	commands
		.getAll()
		.filter( ( command ) => command.isNew && canOpen( command ) );

export function useShortcuts( openLayer: ( layer: Layer ) => void ) {
	const navigate = useNavigate();
	useEffect( () => {
		let firstKey = '';
		let timer = 0;
		const react = ( event: KeyboardEvent ) => {
			const key = event.key.toLowerCase();
			if ( ( event.ctrlKey || event.metaKey ) && key === 'k' ) {
				event.preventDefault();
				openLayer( 'search' );
				return;
			}
			if (
				event.ctrlKey ||
				event.metaKey ||
				event.altKey ||
				isTyping( event.target ) ||
				document.querySelector( '[role=dialog],[role=alertdialog]' )
			) {
				return;
			}
			const pair = firstKey + key;
			window.clearTimeout( timer );
			firstKey = '';
			if ( pair === 'gh' ) {
				void navigate( { to: '/' } );
			} else if ( pair === 'gs' ) {
				void navigate( { to: '/settings' } );
			} else if ( pair.length === 2 && pair.startsWith( 'n' ) ) {
				const command = getNewCommands().find(
					( { shortcut } ) => shortcut === key
				);
				if ( command ) {
					event.preventDefault();
					void navigate( { to: command.to } );
				}
			} else if ( key === '/' ) {
				event.preventDefault();
				openLayer( 'search' );
			} else if ( key === '?' ) {
				openLayer( 'shortcuts' );
			} else if ( key === 'g' || key === 'n' ) {
				firstKey = key;
				timer = window.setTimeout( () => {
					firstKey = '';
				}, WAIT );
			}
		};
		window.addEventListener( 'keydown', react );
		return () => window.removeEventListener( 'keydown', react );
	}, [ navigate, openLayer ] );
}
