import type { Tone } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';

/** What people call the states of assignments and pitches. */
export const getStatuses = (): Record< string, [ string, Tone ] > => ( {
	pitched: [ __( 'Waits for an answer', 'pressylo' ), 'warning' ],
	refused: [ __( 'Not wanted', 'pressylo' ), 'neutral' ],
	offered: [ __( 'Offered', 'pressylo' ), 'warning' ],
	accepted: [ __( 'Under way', 'pressylo' ), 'info' ],
	declined: [ __( 'Declined', 'pressylo' ), 'danger' ],
	completed: [ __( 'Done', 'pressylo' ), 'success' ],
	cancelled: [ __( 'Cancelled', 'pressylo' ), 'neutral' ],
} );
