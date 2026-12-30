import { type ActionOutput, defineAction } from '@pressylo/data';
import type { Tone } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';

export const listPolls = defineAction( 'polls.list_polls', 'GET' );
export const getPoll = defineAction( 'polls.get_poll', 'GET' );
export const createPoll = defineAction( 'polls.create_poll', 'POST' );
export const updatePoll = defineAction( 'polls.update_poll', 'POST' );
export const publishPoll = defineAction( 'polls.publish_poll', 'POST' );
export const archivePoll = defineAction( 'polls.archive_poll', 'POST' );

export type Poll = ActionOutput< 'polls.get_poll' >;

export function describeState( {
	status,
	is_open: isOpen,
}: Pick< Poll, 'status' | 'is_open' > ): { label: string; tone: Tone } {
	if ( status === 'draft' ) {
		return { label: __( 'Draft', 'pressylo' ), tone: 'neutral' };
	}
	return isOpen
		? { label: __( 'Open', 'pressylo' ), tone: 'success' }
		: { label: __( 'Ended', 'pressylo' ), tone: 'info' };
}
