import { type ActionOutput, defineAction } from '@pressylo/data';

export const listPeople = defineAction( 'accounts.list_staff_accounts', 'GET' );
export const getPerson = defineAction( 'accounts.get_staff_account', 'GET' );
export const createPerson = defineAction(
	'accounts.create_staff_account',
	'POST'
);
export const updatePerson = defineAction(
	'accounts.update_staff_account',
	'POST'
);
export const invitePerson = defineAction( 'accounts.invite_staff', 'POST' );
export const suspendPerson = defineAction(
	'accounts.suspend_staff_account',
	'POST'
);
export const handOverWork = defineAction( 'accounts.hand_over_work', 'POST' );
export const reactivatePerson = defineAction(
	'accounts.reactivate_staff_account',
	'POST'
);
export const resetSecondStep = defineAction(
	'accounts.reset_second_step',
	'POST'
);
export const assignRoles = defineAction( 'access.assign_role', 'POST' );
export const listAdvertisers = defineAction(
	'advertising.list_advertisers',
	'GET'
);
export const listRoles = defineAction( 'access.list_roles', 'GET' );

export type Person = ActionOutput< 'accounts.get_staff_account' >;
export type AssignedRole = Person[ 'roles' ][ number ];
export type Role = ActionOutput< 'access.list_roles' >[ 'roles' ][ number ];
