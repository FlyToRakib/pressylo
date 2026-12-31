/**
 * The real website beside the settings, as a phone or a computer shows it.
 */
import { Card, Switch } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { useEffect, useRef, useState } from 'react';

const PHONE_WIDTH = 390;
const COMPUTER_WIDTH = 1280;

/** How wide a box is, also after it changes. */
function useWidth() {
	const box = useRef< HTMLDivElement >( null );
	const [ width, setWidth ] = useState( 0 );
	useEffect( () => {
		if ( ! box.current ) {
			return;
		}
		const observer = new ResizeObserver( ( [ entry ] ) =>
			setWidth( entry?.contentRect.width ?? 0 )
		);
		observer.observe( box.current );
		return () => observer.disconnect();
	}, [] );
	return [ box, width ] as const;
}

export function PagePreview( {
	title,
	url,
	className = '',
}: {
	/** Said to people who do not see it. */
	title: string;
	url: string;
	className?: string;
} ) {
	const [ isPhone, setPhone ] = useState( false );
	const [ box, width ] = useWidth();
	const scrolled = useRef( 0 );
	const pageWidth = isPhone ? PHONE_WIDTH : COMPUTER_WIDTH;
	const scale = width ? Math.min( width / pageWidth, 1 ) : 1;
	return (
		<Card
			isFlush
			title={ __( 'Preview', 'pressylo' ) }
			action={
				<Switch isSelected={ isPhone } onChange={ setPhone }>
					{ __( 'As on a phone', 'pressylo' ) }
				</Switch>
			}
			className={ `overflow-hidden ${ className }` }
		>
			<div
				ref={ box }
				className="h-[70dvh] overflow-hidden border-t border-line bg-sunken"
			>
				<iframe
					title={ title }
					src={ url }
					// After a change people look at the same place as before.
					onLoad={ ( { currentTarget: { contentWindow: page } } ) => {
						page?.scrollTo( 0, scrolled.current );
						page?.addEventListener( 'scroll', () => {
							scrolled.current = page.scrollY;
						} );
					} }
					className="mx-auto block origin-top-left bg-white"
					style={ {
						width: pageWidth,
						height: `${ 70 / scale }dvh`,
						transform: `scale(${ scale })`,
						marginInlineStart: Math.max(
							( width - pageWidth * scale ) / 2,
							0
						),
					} }
				/>
			</div>
		</Card>
	);
}
