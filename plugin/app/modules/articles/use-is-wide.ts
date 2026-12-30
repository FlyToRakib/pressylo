import { useEffect, useState } from 'react';

const WIDE = '(min-width: 1100px)';

/** Whether settings have room beside the text. */
export function useIsWide() {
	const [ isWide, setWide ] = useState(
		() => window.matchMedia( WIDE ).matches
	);
	useEffect( () => {
		const query = window.matchMedia( WIDE );
		const change = () => setWide( query.matches );
		query.addEventListener( 'change', change );
		return () => query.removeEventListener( 'change', change );
	}, [] );
	return isWide;
}
