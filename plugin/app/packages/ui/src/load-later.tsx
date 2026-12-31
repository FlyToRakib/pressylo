/**
 * Parts that the first screen does not need are loaded a moment later. For the
 * screens they look like every other component.
 */
import {
	type ComponentProps,
	type ComponentType,
	createElement,
	lazy,
	type ReactNode,
	Suspense,
} from 'react';

/** Loads them when the browser has nothing else to do. */
const waiting: Array< () => Promise< unknown > > = [];
export const loadWaitingParts = () => {
	const start = window.requestIdleCallback ?? window.setTimeout;
	start( () => waiting.forEach( ( load ) => void load().catch( () => {} ) ) );
};

/**
 * Keeps the type of the component, generics included.
 *
 * @param load   Imports it.
 * @param before What stands there until then: free space in pixels, or a part
 *               made from the same properties.
 */
export function loadLater< Component, Props = never >(
	load: () => Promise< Component >,
	before: number | ( ( props: Props ) => ReactNode ) = 0
): Component {
	waiting.push( load );
	const Part = lazy( async () => ( {
		default: ( await load().catch( async () => {
			// A weak connection gets a second chance. React remembers a failure for good.
			await new Promise( ( done ) => setTimeout( done, 1000 ) );
			return load();
		} ) ) as ComponentType< object >,
	} ) );
	const Placed = ( props: ComponentProps< typeof Part > ) =>
		createElement(
			Suspense,
			{
				fallback:
					typeof before === 'number'
						? createElement( 'div', { style: { height: before } } )
						: before( props as Props ),
			},
			createElement( Part, props )
		);
	return Placed as Component;
}
