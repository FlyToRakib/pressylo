/**
 * Light, dark, or like the device. PHP and a small script in the page set the
 * first look, so nothing flashes.
 */
import { PreferenceContext } from '@pressylo/app';
import {
	defineAction,
	getStart,
	type Preferences,
	useChange,
} from '@pressylo/data';
import { type ReactNode, useEffect, useState } from 'react';

const updatePreferences = defineAction(
	'platform.update_own_preferences',
	'POST'
);

function applyColorMode( colorMode: Preferences[ 'color_mode' ] ) {
	const isDark =
		colorMode === 'dark' ||
		( colorMode === 'system' &&
			matchMedia( '(prefers-color-scheme: dark)' ).matches );
	document.documentElement.dataset.colorMode = isDark ? 'dark' : 'light';
}

export function ThemeProvider( { children }: { children: ReactNode } ) {
	const start = getStart();
	const [ preferences, setPreferences ] = useState( start.preferences );
	const update = useChange( updatePreferences );
	const { color_mode: colorMode } = preferences;
	useEffect( () => {
		applyColorMode( colorMode );
		const device = matchMedia( '(prefers-color-scheme: dark)' );
		const follow = () => applyColorMode( colorMode );
		device.addEventListener( 'change', follow );
		return () => device.removeEventListener( 'change', follow );
	}, [ colorMode ] );
	return (
		<PreferenceContext.Provider
			value={ {
				preferences,
				change: ( changes ) => {
					setPreferences( ( old ) => ( { ...old, ...changes } ) );
					update.mutate( changes );
				},
			} }
		>
			{ children }
		</PreferenceContext.Provider>
	);
}
