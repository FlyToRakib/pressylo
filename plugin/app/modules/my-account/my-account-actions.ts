import { defineAction } from '@pressylo/data';

export const getMyAccount = defineAction( 'accounts.get_own_account', 'GET' );
export const updateMyAccount = defineAction(
	'accounts.update_own_account',
	'POST'
);
