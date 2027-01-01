/**
 * Dates and numbers in the language of the person and the time zone of the
 * publication. The browser knows the rules of every language.
 */
import { getStart } from './start';

const getLocale = () => getStart().locale.replaceAll( '_', '-' );

/** Making one is slow, and a list needs hundreds. */
const formats = new Map< string, Intl.DateTimeFormat >();
function getFormat(
	options: Intl.DateTimeFormatOptions,
	locale = getLocale()
): Intl.DateTimeFormat {
	const key = locale + JSON.stringify( options );
	let format = formats.get( key );
	if ( ! format ) {
		format = new Intl.DateTimeFormat( locale, options );
		formats.set( key, format );
	}
	return format;
}

export const formatNumber = ( number: number, decimals = 0 ) =>
	new Intl.NumberFormat( getLocale(), {
		minimumFractionDigits: decimals,
		maximumFractionDigits: decimals,
	} ).format( number );

/**
 * The server writes moments in UTC: "2027-01-05 08:30:00" or seconds. With an
 * offset at the end, they say it themselves.
 */
export const readMoment = ( moment: string | number ) =>
	new Date(
		typeof moment === 'number'
			? moment * 1000
			: moment
					.replace( ' ', 'T' )
					.replace( /(Z|[+-]\d\d:\d\d)?$/, ( zone ) => zone || 'Z' )
	);

/**
 * A day without a time. A moment is written as the day it was at the
 * publication.
 *
 * @param date E.g. "2027-01-05", or a moment from the server.
 */
export function formatDate( date: string | null ) {
	if ( ! date ) {
		return '';
	}
	const isMoment = date.length > 10;
	return getFormat( {
		dateStyle: 'long',
		timeZone: isMoment ? getStart().timezone : 'UTC',
	} ).format( readMoment( isMoment ? date : `${ date } 00:00:00` ) );
}

/**
 * An hour as on a clock on the wall.
 *
 * @param hour 0 to 23.
 */
export const formatHour = ( hour: number ) =>
	getFormat( { timeStyle: 'short', timeZone: 'UTC' } ).format(
		new Date( Date.UTC( 2000, 0, 1, hour ) )
	);

/**
 * Name of a weekday.
 *
 * @param weekday 0 is Sunday.
 */
export const formatWeekday = ( weekday: number ) =>
	// 2 January 2000 was a Sunday.
	getFormat( { weekday: 'long', timeZone: 'UTC' } ).format(
		new Date( Date.UTC( 2000, 0, 2 + weekday ) )
	);

/**
 * A moment, in the time zone of the publication.
 *
 * @param moment From the server.
 */
export const formatDateTime = ( moment: string | number | null ) =>
	moment
		? getFormat( {
				dateStyle: 'medium',
				timeStyle: 'short',
				timeZone: getStart().timezone,
			} ).format( readMoment( moment ) )
		: '';

/**
 * "5 minutes ago", and the date when it was long ago.
 *
 * @param moment From the server.
 */
export function formatTimeAgo( moment: string | number ) {
	const minutes = Math.max(
		Math.floor( ( Date.now() - readMoment( moment ).getTime() ) / 60_000 ),
		0
	);
	if ( minutes >= 1440 ) {
		return formatDateTime( moment );
	}
	const format = new Intl.RelativeTimeFormat( getLocale(), {
		numeric: 'auto',
	} );
	return minutes >= 60
		? format.format( -Math.floor( minutes / 60 ), 'hour' )
		: format.format( -minutes, 'minute' );
}

/** Only the time of a moment, at the publication. */
export const formatTime = ( moment: string ) =>
	getFormat( {
		timeStyle: 'short',
		timeZone: getStart().timezone,
	} ).format( readMoment( moment ) );

/**
 * A part of a day, e.g. "January 2027" or "Tue 5".
 *
 * @param day  E.g. "2027-01-05".
 * @param part Which one.
 */
export const formatDayPart = ( day: string, part: 'month' | 'day' | 'full' ) =>
	getFormat( {
		timeZone: 'UTC',
		...{
			month: { month: 'long', year: 'numeric' } as const,
			day: { weekday: 'short', day: 'numeric' } as const,
			full: { weekday: 'long', day: 'numeric', month: 'long' } as const,
		}[ part ],
	} ).format( readMoment( `${ day } 00:00:00` ) );

/**
 * Some days in a row, e.g. "December 27, 2026 – January 2, 2027". What both
 * ends share is written once.
 *
 * @param from  The first day, e.g. "2026-12-27".
 * @param until The last day.
 */
export const formatDays = ( from: string, until: string ) =>
	getFormat( {
		timeZone: 'UTC',
		day: 'numeric',
		month: 'long',
		year: 'numeric',
	} ).formatRange(
		readMoment( `${ from } 00:00:00` ),
		readMoment( `${ until } 00:00:00` )
	);

/** Today at the publication, e.g. "2027-01-05". */
export const getToday = () =>
	getFormat(
		{
			timeZone: getStart().timezone,
			year: 'numeric',
			month: '2-digit',
			day: '2-digit',
		},
		'en-CA'
	).format( new Date() );

/** How a clock at the publication reads a moment, as if it were UTC. */
function readClock( moment: number ) {
	const parts = Object.fromEntries(
		getFormat(
			{
				timeZone: getStart().timezone,
				hourCycle: 'h23',
				year: 'numeric',
				month: '2-digit',
				day: '2-digit',
				hour: '2-digit',
				minute: '2-digit',
			},
			'en-CA'
		)
			.formatToParts( moment )
			.map( ( { type, value } ) => [ type, value ] )
	);
	return `${ parts.year?.padStart( 4, '0' ) }-${ parts.month }-${ parts.day }T${ parts.hour }:${ parts.minute }`;
}

/**
 * Day and time at the publication, for fields.
 *
 * @param moment From the server, or null.
 * @return E.g. [ "2027-01-05", "08:30" ].
 */
export const splitMoment = ( moment: string | null ) =>
	moment
		? ( readClock( readMoment( moment ).getTime() ).split( 'T' ) as [
				day: string,
				time: string,
			] )
		: ( [ '', '' ] as [ day: string, time: string ] );

/**
 * The other way: what stands in the fields, for the server.
 *
 * @param day  E.g. "2027-01-05".
 * @param time E.g. "08:30".
 */
export function joinMoment( day: string, time: string ) {
	const wanted = Date.parse( `${ day }T${ time || '00:00' }:00Z` );
	let moment = wanted;
	// The second time only matters on days when the clocks change.
	for ( let turn = 0; turn < 2; turn++ ) {
		moment += wanted - Date.parse( `${ readClock( moment ) }:00Z` );
	}
	return new Date( moment ).toISOString().slice( 0, 19 ) + 'Z';
}
