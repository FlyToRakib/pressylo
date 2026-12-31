import { useEffect, useState } from 'react';

/**
 * Whether the window has at least this width.
 *
 * @param pixels Width.
 */
export function useScreenWidth( pixels: number ) {
	const text = `(min-width: ${ pixels }px)`;
	const [ isWide, setWide ] = useState(
		() => window.matchMedia( text ).matches
	);
	useEffect( () => {
		const query = window.matchMedia( text );
		const change = () => setWide( query.matches );
		change();
		query.addEventListener( 'change', change );
		return () => query.removeEventListener( 'change', change );
	}, [ text ] );
	return isWide;
}
