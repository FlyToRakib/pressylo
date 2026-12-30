import { type ActionOutput, defineAction, type ListItem } from '@pressylo/data';

export const listAssignments = defineAction(
	'assignments.list_assignments',
	'GET'
);
export const createAssignment = defineAction(
	'assignments.create_assignment',
	'POST'
);
export const updateAssignment = defineAction(
	'assignments.update_assignment',
	'POST'
);
export const acceptAssignment = defineAction(
	'assignments.accept_assignment',
	'POST'
);
export const declineAssignment = defineAction(
	'assignments.decline_assignment',
	'POST'
);
export const completeAssignment = defineAction(
	'assignments.complete_assignment',
	'POST'
);
export const cancelAssignment = defineAction(
	'assignments.cancel_assignment',
	'POST'
);
export const submitPitch = defineAction( 'assignments.submit_pitch', 'POST' );
export const acceptPitch = defineAction( 'assignments.accept_pitch', 'POST' );
export const declinePitch = defineAction( 'assignments.decline_pitch', 'POST' );
export const getCalendar = defineAction( 'assignments.get_calendar', 'GET' );
export const moveCalendarItem = defineAction(
	'assignments.move_calendar_item',
	'POST'
);

export type Assignment = ListItem< 'assignments.list_assignments' >;
export type CalendarItem =
	ActionOutput< 'assignments.get_calendar' >[ 'items' ][ number ];
