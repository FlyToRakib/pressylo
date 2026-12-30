import { defineAction } from '@pressylo/data';

/** Without a service it uses what is saved for all emails. */
export const sendTest = defineAction( 'platform.send_test_email', 'POST' );
