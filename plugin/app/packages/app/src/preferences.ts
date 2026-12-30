/**
 * What a person has chosen for the Newsroom: look, menu and columns of lists.
 */
import type { Preferences } from '@pressylo/data';
import { createContext, useContext } from 'react';

interface PreferenceTools {
	preferences: Preferences;
	change: ( changes: Partial< Preferences > ) => void;
}

export const PreferenceContext = createContext< PreferenceTools | null >(
	null
);
export const usePreferences = () => useContext( PreferenceContext )!;
