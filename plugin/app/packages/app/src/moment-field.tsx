/**
 * A day with a time, on the clock of the publication.
 */
import { joinMoment, splitMoment } from '@pressylo/data';
import { TextField } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import { useState } from 'react';
import { DateField } from './lazy-date-field';

const USUAL_TIME = '09:00';

export function MomentField( {
	label,
	help,
	error,
	value,
	onChange,
}: {
	label: string;
	help?: string;
	error?: string | undefined;
	/** From the server, or null. */
	value: string | null;
	onChange: ( moment: string | null ) => void;
} ) {
	const [ first ] = useState( () => splitMoment( value ) );
	const [ day, setDay ] = useState( first[ 0 ] );
	const [ time, setTime ] = useState( first[ 1 ] || USUAL_TIME );
	const change = ( newDay: string, newTime: string ) => {
		setDay( newDay );
		setTime( newTime );
		onChange( newDay ? joinMoment( newDay, newTime ) : null );
	};
	return (
		<div role="group" aria-label={ label } className="grid gap-1.5">
			<div className="flex flex-wrap items-start gap-3">
				<div className="max-w-60 flex-1 basis-44">
					<DateField
						label={ label }
						error={ error }
						value={ day }
						onChange={ ( newDay ) => change( newDay, time ) }
					/>
				</div>
				{ day && (
					<TextField
						label={ __( 'Time', 'pressylo' ) }
						type="time"
						value={ time }
						onChange={ ( newTime ) => change( day, newTime ) }
						className="w-36"
					/>
				) }
			</div>
			{ help && <p className="text-[13px] text-muted">{ help }</p> }
		</div>
	);
}
