/**
 * A small month above the list of the day on a phone. A dot says that
 * something is on that day.
 */
import { formatDayPart, getStart, getToday, splitMoment } from '@pressylo/data';
import { joinClasses } from '@pressylo/ui';
import type { CalendarItem } from './assignment-actions';
import { getShownDays } from './calendar-days';

export function SmallMonth( {
	day: current,
	items,
	onChoose,
}: {
	day: string;
	items: CalendarItem[];
	onChoose: ( day: string ) => void;
} ) {
	const days = getShownDays( 'month', current, getStart().first_day_of_week );
	const full = new Set(
		items.map( ( { moment } ) => splitMoment( moment )[ 0 ] )
	);
	const today = getToday();
	return (
		<ol className="grid grid-cols-7 gap-0.5 rounded-lg border border-line bg-card p-1.5">
			{ days.map( ( day ) => (
				<li key={ day }>
					<button
						type="button"
						aria-label={ formatDayPart( day, 'full' ) }
						aria-pressed={ day === current }
						onClick={ () => onChoose( day ) }
						className={ joinClasses(
							'relative grid min-h-11 w-full place-items-center rounded-md text-[13px]',
							day === current &&
								'bg-accent font-semibold text-white',
							day !== current &&
								day === today &&
								'font-semibold text-accent-text',
							day.slice( 0, 7 ) !== current.slice( 0, 7 ) &&
								'text-muted'
						) }
					>
						{ Number( day.slice( 8 ) ) }
						{ full.has( day ) && (
							<span
								aria-hidden
								className="absolute bottom-1.5 size-1 rounded-full bg-current"
							/>
						) }
					</button>
				</li>
			) ) }
		</ol>
	);
}
