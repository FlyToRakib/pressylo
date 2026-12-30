/**
 * One bar for each day. The same numbers always stand in a table below, so
 * the picture is not read aloud.
 */
import { useState } from 'react';

export interface DayValue {
	/** What stands above the bar when somebody points at it. */
	label: string;
	value: number;
	/** The value as people read it. */
	text: string;
}

export function DayChart( { days }: { days: DayValue[] } ) {
	const [ pointed, setPointed ] = useState< number | null >( null );
	const most = Math.max( 1, ...days.map( ( { value } ) => value ) );
	const shown = pointed === null ? undefined : days[ pointed ];
	return (
		<div aria-hidden className="grid gap-1.5">
			<p className="min-h-5 text-[13px] text-muted">
				{ shown && (
					<>
						<strong className="text-ink">{ shown.text }</strong>{ ' ' }
						{ shown.label }
					</>
				) }
			</p>
			<div
				className="flex h-40 items-end border-b border-line-strong"
				onPointerLeave={ () => setPointed( null ) }
			>
				{ days.map( ( { label, value }, index ) => (
					<div
						key={ label }
						className="flex h-full min-w-0 flex-1 items-end justify-center px-px"
						onPointerEnter={ () => setPointed( index ) }
					>
						<div
							className={ `w-full max-w-6 rounded-t-sm ${ pointed === index ? 'bg-accent-hover' : 'bg-accent' }` }
							style={ { height: `${ ( value / most ) * 100 }%` } }
						/>
					</div>
				) ) }
			</div>
			{ days.length > 1 && (
				<div className="flex justify-between text-[13px] text-muted">
					<span>{ days[ 0 ]!.label }</span>
					<span>{ days.at( -1 )!.label }</span>
				</div>
			) }
		</div>
	);
}
