/**
 * Days of the calendar, written as "2027-01-05". They have no time zone.
 */
export type CalendarView = 'day' | 'week' | 'month';

const DAY = 86_400_000;

export const addDays = ( day: string, count: number ) =>
	new Date( Date.parse( `${ day }T00:00:00Z` ) + count * DAY )
		.toISOString()
		.slice( 0, 10 );

const getWeekday = ( day: string ) =>
	new Date( `${ day }T00:00:00Z` ).getUTCDay();

const getWeekStart = ( day: string, firstWeekday: number ) =>
	addDays( day, -( ( getWeekday( day ) - firstWeekday + 7 ) % 7 ) );

/**
 * All days that are shown. A month is filled up to whole weeks.
 *
 * @param view         What is shown.
 * @param day          A day in it.
 * @param firstWeekday 0 for Sunday.
 */
export function getShownDays(
	view: CalendarView,
	day: string,
	firstWeekday: number
) {
	if ( view === 'day' ) {
		return [ day ];
	}
	if ( view === 'week' ) {
		const start = getWeekStart( day, firstWeekday );
		return Array.from( { length: 7 }, ( _, place ) =>
			addDays( start, place )
		);
	}
	const start = getWeekStart( `${ day.slice( 0, 8 ) }01`, firstWeekday );
	const next = moveView( 'month', day, 1 );
	const days: string[] = [];
	for (
		let one = start;
		one < next || days.length % 7;
		one = addDays( one, 1 )
	) {
		days.push( one );
	}
	return days;
}

/**
 * The same view, some steps later. A month always begins at its first day.
 *
 * @param view  What is shown.
 * @param day   A day in it.
 * @param steps Less than 0 for earlier.
 */
export function moveView( view: CalendarView, day: string, steps: number ) {
	if ( view !== 'month' ) {
		return addDays( day, steps * ( view === 'week' ? 7 : 1 ) );
	}
	const [ year, month ] = day.split( '-' ).map( Number ) as [
		number,
		number,
	];
	return new Date( Date.UTC( year, month - 1 + steps, 1 ) )
		.toISOString()
		.slice( 0, 10 );
}
