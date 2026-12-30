/**
 * Days and a time at which something is repeated.
 */
import { SelectField, TextField } from '@pressylo/ui';
import { __, sprintf } from '@wordpress/i18n';

export interface WeekPlan {
	days?: 'every_day' | 'weekdays' | 'once_a_week';
	/** 0 is Sunday. */
	weekday?: number;
	/** E.g. "07:00". */
	time?: string;
}

const getDays = () => [
	{ value: 'every_day', label: __( 'Every day', 'pressylo' ) },
	{ value: 'weekdays', label: __( 'On working days', 'pressylo' ) },
	{ value: 'once_a_week', label: __( 'Once a week', 'pressylo' ) },
];

const getWeekdays = () =>
	[
		__( 'Sunday', 'pressylo' ),
		__( 'Monday', 'pressylo' ),
		__( 'Tuesday', 'pressylo' ),
		__( 'Wednesday', 'pressylo' ),
		__( 'Thursday', 'pressylo' ),
		__( 'Friday', 'pressylo' ),
		__( 'Saturday', 'pressylo' ),
	].map( ( label, day ) => ( { value: String( day ), label } ) );

/** The plan in a few words. */
export function describeWeekPlan( { days, weekday = 1, time = '' }: WeekPlan ) {
	return sprintf(
		/* translators: 1: a day, e.g. "Every day" or "Monday". 2: a time. */
		__( '%1$s at %2$s', 'pressylo' ),
		days === 'once_a_week'
			? getWeekdays()[ weekday ]!.label
			: getDays().find( ( { value } ) => value === days )!.label,
		time
	);
}

export function WeekPlanFields( {
	plan,
	errors,
	onChange,
}: {
	plan: WeekPlan;
	/** By name, as an action gives them. */
	errors: Record< string, string >;
	onChange: ( plan: WeekPlan ) => void;
} ) {
	return (
		<div className="grid gap-4 sm:grid-cols-3">
			<SelectField
				label={ __( 'Days', 'pressylo' ) }
				choices={ getDays() }
				value={ plan.days ?? 'every_day' }
				onChange={ ( days ) =>
					onChange( {
						...plan,
						days: days as NonNullable< WeekPlan[ 'days' ] >,
					} )
				}
			/>
			{ plan.days === 'once_a_week' && (
				<SelectField
					label={ __( 'Day', 'pressylo' ) }
					choices={ getWeekdays() }
					value={ String( plan.weekday ) }
					onChange={ ( day ) =>
						onChange( { ...plan, weekday: Number( day ) } )
					}
				/>
			) }
			<TextField
				type="time"
				label={ __( 'Time', 'pressylo' ) }
				value={ plan.time ?? '' }
				error={ errors[ 'schedule.time' ] }
				isRequired
				onChange={ ( time ) => onChange( { ...plan, time } ) }
			/>
		</div>
	);
}
