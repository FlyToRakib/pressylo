/**
 * A day, typed or chosen in a calendar. Loaded only with forms that need it.
 */
import { getStart } from '@pressylo/data';
import { FieldLabel, joinClasses } from '@pressylo/ui';
import { type CalendarDate, parseDate } from '@internationalized/date';
import { __ } from '@wordpress/i18n';
import { CalendarDays, ChevronLeft, ChevronRight } from 'lucide-react';
import { useState } from 'react';
import {
	Button,
	Calendar,
	CalendarCell,
	CalendarGrid,
	DateInput,
	DatePicker,
	DateSegment,
	Dialog,
	FieldError,
	Group,
	Heading,
	Popover,
	Text,
} from 'react-aria-components';

interface DateFieldProps {
	label: string;
	help?: string | undefined;
	error?: string | undefined;
	isRequired?: boolean;
	/** E.g. "2027-01-05", or empty. */
	value: string;
	onChange: ( value: string ) => void;
}

const WEEK_DAYS = [ 'sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat' ] as const;
const BUTTON =
	'grid size-11 place-items-center rounded-md text-muted hover:bg-sunken md:size-9';

/** Somebody who types "2027" is in the years 2, 20 and 202 first. */
const FIRST_WHOLE_YEAR = 1000;

const readDate = ( value: string ): CalendarDate | null => {
	try {
		return value ? parseDate( value ) : null;
	} catch {
		return null;
	}
};

export default function DateField( {
	label,
	help,
	error,
	isRequired,
	value,
	onChange,
}: DateFieldProps ) {
	const [ halfTyped, setHalfTyped ] = useState< CalendarDate | null >( null );
	const change = ( date: CalendarDate | null ) => {
		const isHalf = date !== null && date.year < FIRST_WHOLE_YEAR;
		setHalfTyped( isHalf ? date : null );
		onChange( date && ! isHalf ? date.toString() : '' );
	};
	return (
		<DatePicker
			shouldForceLeadingZeros
			value={ readDate( value ) ?? halfTyped }
			onChange={ change }
			isRequired={ isRequired ?? false }
			isInvalid={ Boolean( error ) }
			validationBehavior="aria"
			firstDayOfWeek={
				WEEK_DAYS[ getStart().first_day_of_week ] ?? 'mon'
			}
			className="grid content-start gap-1"
		>
			<FieldLabel isRequired={ isRequired }>{ label }</FieldLabel>
			<Group
				className={ joinClasses(
					'flex h-11 max-w-60 items-center rounded-md border bg-card ps-3 md:h-9',
					error ? 'border-danger' : 'border-line-strong'
				) }
			>
				<DateInput className="flex flex-1">
					{ ( segment ) => (
						<DateSegment
							segment={ segment }
							className="rounded-sm px-0.5 tabular-nums outline-none focus:bg-accent focus:text-white data-[placeholder]:min-w-6 data-[placeholder]:text-center data-[placeholder]:text-subtle data-[placeholder]:focus:text-white"
						/>
					) }
				</DateInput>
				<Button className={ BUTTON }>
					<CalendarDays size={ 16 } aria-hidden />
				</Button>
			</Group>
			{ help && (
				<Text slot="description" className="text-[13px] text-muted">
					{ help }
				</Text>
			) }
			<FieldError className="text-[13px] font-medium text-danger">
				{ error }
			</FieldError>
			<Popover className="animate-appear rounded-md border border-line bg-card p-3 text-ink shadow-lg">
				<Dialog
					aria-label={ __( 'Choose a day', 'pressylo' ) }
					className="outline-none"
				>
					<Calendar>
						<header className="mb-1 flex items-center justify-between">
							<Button slot="previous" className={ BUTTON }>
								<ChevronLeft
									size={ 18 }
									aria-hidden
									className="rtl:rotate-180"
								/>
							</Button>
							<Heading className="font-semibold" />
							<Button slot="next" className={ BUTTON }>
								<ChevronRight
									size={ 18 }
									aria-hidden
									className="rtl:rotate-180"
								/>
							</Button>
						</header>
						<CalendarGrid>
							{ ( date ) => (
								<CalendarCell
									date={ date }
									className="grid size-10 cursor-pointer place-items-center rounded-md outline-none hover:bg-sunken data-[focus-visible]:outline-2 data-[focus-visible]:outline-accent-text data-[outside-month]:hidden data-[selected]:bg-accent data-[selected]:text-white"
								/>
							) }
						</CalendarGrid>
					</Calendar>
				</Dialog>
			</Popover>
		</DatePicker>
	);
}
