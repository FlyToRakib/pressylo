/**
 * What is published, planned and due. Things move by drag, by the menu and by
 * keyboard. On a phone the days stand below each other.
 */
import {
	getLinkTo,
	Loaded,
	MomentField,
	useDeskChoices,
	useListState,
	useSectionChoices,
} from '@pressylo/app';
import {
	can,
	formatDayPart,
	formatTime,
	getStart,
	getToday,
	joinMoment,
	splitMoment,
	useAction,
	useChange,
} from '@pressylo/data';
import {
	ActionRow,
	Button,
	Dialog,
	IconButton,
	joinClasses,
	Notice,
	PageHeader,
	SelectField,
	showError,
	showMessage,
	useScreenWidth,
} from '@pressylo/ui';
import { Link } from '@tanstack/react-router';
import { __, sprintf } from '@wordpress/i18n';
import {
	CalendarClock,
	ChevronLeft,
	ChevronRight,
	ClipboardList,
	Clock,
	type LucideIcon,
	Newspaper,
	Plus,
} from 'lucide-react';
import { useState } from 'react';
import { nameArticle } from '../articles/article-names';
import {
	type CalendarItem,
	getCalendar,
	moveCalendarItem,
} from './assignment-actions';
import { AssignmentForm } from './assignment-form';
import { SmallMonth } from './small-month';
import {
	addDays,
	type CalendarView,
	getShownDays,
	moveView,
} from './calendar-days';

const getKinds = (): Record< string, [ LucideIcon, string ] > => ( {
	publication: [ Newspaper, __( 'On the website', 'pressylo' ) ],
	deadline: [ Clock, __( 'Article is due', 'pressylo' ) ],
	assignment: [ ClipboardList, __( 'Assignment is due', 'pressylo' ) ],
} );

function MoveDialog( {
	item,
	isPending,
	error,
	onMove,
	onClose,
}: {
	item: CalendarItem;
	isPending: boolean;
	error: Error | null;
	onMove: ( moment: string ) => void;
	onClose: () => void;
} ) {
	const [ moment, setMoment ] = useState< string | null >( item.moment );
	return (
		<Dialog
			title={ __( 'Move to another time', 'pressylo' ) }
			isOpen
			onClose={ onClose }
		>
			{ error && <Notice tone="danger">{ error.message }</Notice> }
			<p className="font-semibold">{ nameArticle( item.title ) }</p>
			<MomentField
				label={ __( 'Day', 'pressylo' ) }
				value={ moment }
				onChange={ setMoment }
			/>
			<ActionRow>
				<Button onPress={ onClose }>
					{ __( 'Cancel', 'pressylo' ) }
				</Button>
				<Button
					kind="main"
					isPending={ isPending }
					isDisabled={ ! moment }
					onPress={ () => moment && onMove( moment ) }
				>
					{ __( 'Move', 'pressylo' ) }
				</Button>
			</ActionRow>
		</Dialog>
	);
}

function Entry( {
	item,
	onDrag,
	onMove,
}: {
	item: CalendarItem;
	onDrag: ( item: CalendarItem | null ) => void;
	onMove: ( item: CalendarItem ) => void;
} ) {
	const [ Icon, kind ] = getKinds()[ item.kind ]!;
	const name = nameArticle( item.title );
	const isLate =
		item.kind !== 'publication' &&
		Date.parse( `${ item.moment.replace( ' ', 'T' ) }Z` ) < Date.now();
	return (
		<li
			draggable={ item.may_move }
			onDragStart={ ( event ) => {
				event.dataTransfer.setData( 'text/plain', name );
				event.dataTransfer.effectAllowed = 'move';
				onDrag( item );
			} }
			onDragEnd={ () => onDrag( null ) }
			className={ joinClasses(
				'flex min-w-0 items-start gap-1 rounded-md border bg-card ps-2',
				item.may_move && 'md:cursor-grab',
				isLate ? 'border-danger' : 'border-line'
			) }
		>
			<Link
				{ ...getLinkTo( item.path ) }
				draggable={ false }
				className="min-w-0 flex-1 py-1.5 pe-2 text-[13px] hover:underline"
			>
				<span className="flex items-center gap-1 text-muted">
					<Icon
						size={ 14 }
						aria-label={ kind }
						className="shrink-0"
					/>
					{ formatTime( item.moment ) }
					{ isLate && (
						<strong className="text-danger">
							{ __( 'Late', 'pressylo' ) }
						</strong>
					) }
				</span>
				<span className="line-clamp-3 font-semibold break-words">
					{ name }
				</span>
				<span className="block truncate text-muted">
					{ [ item.person_name, item.section_name ]
						.filter( Boolean )
						.join( ' · ' ) }
				</span>
			</Link>
			{ item.may_move && (
				<IconButton
					icon={ CalendarClock }
					label={ sprintf(
						/* translators: %s: headline. */
						__( 'Move: %s', 'pressylo' ),
						name
					) }
					onPress={ () => onMove( item ) }
				/>
			) }
		</li>
	);
}

function Days( {
	view,
	day: current,
	days,
	items,
	onAdd,
}: {
	view: CalendarView;
	day: string;
	days: string[];
	items: CalendarItem[];
	/** Null when this person may not give assignments. */
	onAdd: ( ( day: string ) => void ) | null;
} ) {
	const today = getToday();
	const [ dragged, setDragged ] = useState< CalendarItem | null >( null );
	const [ target, setTarget ] = useState( '' );
	const [ moving, setMoving ] = useState< CalendarItem | null >( null );
	const move = useChange( moveCalendarItem, {
		refreshes: [ 'articles', 'workflow' ],
		onFinished: () => {
			setMoving( null );
			showMessage( __( 'It was moved.', 'pressylo' ) );
		},
	} );
	const send = (
		item: CalendarItem,
		moment: string,
		onError?: ( error: Error ) => void
	) =>
		move.mutate(
			{
				kind: item.kind as 'deadline',
				record_id: item.record_id,
				version: item.version,
				moment,
			},
			onError && { onError }
		);
	const byDay = new Map< string, CalendarItem[] >();
	items.forEach( ( item ) => {
		const [ itemDay ] = splitMoment( item.moment );
		byDay.set( itemDay, [ ...( byDay.get( itemDay ) ?? [] ), item ] );
	} );
	return (
		<>
			<ol
				className={ joinClasses(
					'grid gap-2',
					view !== 'day' && 'lg:grid-cols-7 lg:gap-1'
				) }
			>
				{ days.map( ( day ) => {
					const found = byDay.get( day ) ?? [];
					const isOther =
						view === 'month' &&
						day.slice( 0, 7 ) !== current.slice( 0, 7 );
					return (
						<li
							key={ day }
							onDragOver={ ( event ) => {
								if ( dragged ) {
									event.preventDefault();
									setTarget( day );
								}
							} }
							onDrop={ ( event ) => {
								event.preventDefault();
								setTarget( '' );
								setDragged( null );
								if ( ! dragged ) {
									return;
								}
								const [ from, time ] = splitMoment(
									dragged.moment
								);
								if ( from !== day ) {
									send(
										dragged,
										joinMoment( day, time ),
										showError
									);
								}
							} }
							className={ joinClasses(
								'grid min-w-0 content-start gap-1.5 rounded-md border-2 p-1.5',
								view === 'month' && 'lg:min-h-28',
								view === 'week' && 'lg:min-h-80',
								isOther ? 'bg-page' : 'bg-sunken',
								target === day && dragged
									? 'border-accent'
									: 'border-transparent',
								// On a phone only days with something, and today.
								view !== 'day' &&
									! found.length &&
									day !== today &&
									'max-lg:hidden'
							) }
						>
							<div className="flex min-h-9 items-center justify-between gap-1">
								<h2
									className={ joinClasses(
										'px-1 text-[13px]',
										day === today
											? 'rounded-md bg-accent px-2 font-semibold text-white'
											: 'font-semibold',
										isOther &&
											day !== today &&
											'font-normal text-muted'
									) }
								>
									<time dateTime={ day }>
										<span className="lg:hidden">
											{ formatDayPart( day, 'full' ) }
										</span>
										<span className="max-lg:hidden">
											{ formatDayPart(
												day,
												view === 'day' ? 'full' : 'day'
											) }
										</span>
									</time>
								</h2>
								{ onAdd && (
									<IconButton
										icon={ Plus }
										label={ sprintf(
											/* translators: %s: day. */
											__(
												'New assignment for %s',
												'pressylo'
											),
											formatDayPart( day, 'full' )
										) }
										onPress={ () => onAdd( day ) }
									/>
								) }
							</div>
							{ found.length > 0 && (
								<ul className="grid gap-1.5">
									{ found.map( ( item ) => (
										<Entry
											key={ `${ item.kind }-${ item.record_id }` }
											item={ item }
											onDrag={ ( moved ) => {
												setDragged( moved );
												setTarget( '' );
											} }
											onMove={ ( chosen ) => {
												move.reset();
												setMoving( chosen );
											} }
										/>
									) ) }
								</ul>
							) }
							{ view === 'day' && ! found.length && (
								<p className="px-1 pb-2 text-muted">
									{ __( 'Nothing on this day.', 'pressylo' ) }
								</p>
							) }
						</li>
					);
				} ) }
			</ol>
			{ moving && (
				<MoveDialog
					item={ moving }
					isPending={ move.isPending }
					error={ move.error }
					onMove={ ( moment ) => send( moving, moment ) }
					onClose={ () => setMoving( null ) }
				/>
			) }
		</>
	);
}

export default function CalendarScreen() {
	const { state, change } = useListState();
	const [ added, setAdded ] = useState( '' );
	const sections = useSectionChoices();
	const desks = useDeskChoices();
	const isWide = useScreenWidth( 1024 );
	const usualView = isWide ? 'week' : 'day';
	const view = (
		[ 'day', 'week', 'month' ].includes( state.view ?? '' )
			? state.view
			: usualView
	) as CalendarView;
	const day = /^\d{4}-\d\d-\d\d$/.test( state.day ?? '' )
		? state.day!
		: getToday();
	const days = getShownDays( view, day, getStart().first_day_of_week );
	// The small month on a phone needs to know which days have something.
	const asked =
		! isWide && view === 'day'
			? getShownDays( 'month', day, getStart().first_day_of_week )
			: days;
	const calendar = useAction(
		getCalendar,
		{
			from: joinMoment( asked[ 0 ]!, '00:00' ),
			until: joinMoment( addDays( asked.at( -1 )!, 1 ), '00:00' ),
			section_id: Number( state.section_id ?? 0 ),
			desk_id: Number( state.desk_id ?? 0 ),
		},
		{ keepsOld: true, interval: 60_000 }
	);
	const title = {
		day: formatDayPart( day, 'full' ),
		week: `${ formatDayPart( days[ 0 ]!, 'day' ) } – ${ formatDayPart( days.at( -1 )!, 'day' ) }, ${ formatDayPart( days[ 0 ]!, 'month' ) }`,
		month: formatDayPart( day, 'month' ),
	}[ view ];
	return (
		<>
			<PageHeader
				title={ __( 'Calendar', 'pressylo' ) }
				actions={
					<>
						<SelectField
							label={ __( 'Section', 'pressylo' ) }
							isLabelHidden
							choices={ [
								{
									value: '0',
									label: __( 'All sections', 'pressylo' ),
								},
								...sections,
							] }
							value={ state.section_id ?? '0' }
							onChange={ ( value ) =>
								change( {
									section_id: value === '0' ? '' : value,
								} )
							}
						/>
						{ desks.length > 0 && (
							<SelectField
								label={ __( 'Desk', 'pressylo' ) }
								isLabelHidden
								choices={ [
									{
										value: '0',
										label: __( 'All desks', 'pressylo' ),
									},
									...desks,
								] }
								value={ state.desk_id ?? '0' }
								onChange={ ( value ) =>
									change( {
										desk_id: value === '0' ? '' : value,
									} )
								}
							/>
						) }
						<SelectField
							label={ __( 'View', 'pressylo' ) }
							isLabelHidden
							choices={ [
								{
									value: 'day',
									label: __( 'Day', 'pressylo' ),
								},
								{
									value: 'week',
									label: __( 'Week', 'pressylo' ),
								},
								{
									value: 'month',
									label: __( 'Month', 'pressylo' ),
								},
							] }
							value={ view }
							onChange={ ( value ) => change( { view: value } ) }
						/>
					</>
				}
			/>
			<div className="mb-3 flex flex-wrap items-center gap-2">
				<IconButton
					icon={ ChevronLeft }
					label={ __( 'Earlier', 'pressylo' ) }
					onPress={ () =>
						change( { day: moveView( view, day, -1 ) } )
					}
				/>
				<Button onPress={ () => change( { day: '' } ) }>
					{ __( 'Today', 'pressylo' ) }
				</Button>
				<IconButton
					icon={ ChevronRight }
					label={ __( 'Later', 'pressylo' ) }
					onPress={ () =>
						change( { day: moveView( view, day, 1 ) } )
					}
				/>
				<p aria-live="polite" className="text-base font-semibold">
					{ title }
				</p>
			</div>
			<Loaded questions={ [ calendar ] }>
				{ () => (
					<div className="grid gap-3">
						{ calendar.data!.is_full && (
							<Notice tone="warning">
								{ __(
									'There is more than fits here. Please choose a section or a shorter time.',
									'pressylo'
								) }
							</Notice>
						) }
						{ view === 'day' && ! isWide && (
							<SmallMonth
								day={ day }
								items={ calendar.data!.items }
								onChoose={ ( chosen ) =>
									change( { day: chosen } )
								}
							/>
						) }
						<Days
							view={ view }
							day={ day }
							days={ days }
							items={ calendar.data!.items }
							onAdd={
								can( 'manage_assignments' ) ? setAdded : null
							}
						/>
					</div>
				) }
			</Loaded>
			{ added && (
				<AssignmentForm
					purpose="create"
					assignment={ null }
					day={ joinMoment( added, '17:00' ) }
					onClose={ () => setAdded( '' ) }
				/>
			) }
		</>
	);
}
