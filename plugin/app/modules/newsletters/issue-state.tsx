/**
 * Where an issue stands.
 */
import { Badge } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';
import type { Issue } from './newsletter-actions';

export const getIssueStates = () => [
	{
		value: 'draft' as const,
		label: __( 'Draft', 'pressylo' ),
		tone: 'neutral' as const,
	},
	{
		value: 'scheduled' as const,
		label: __( 'Planned', 'pressylo' ),
		tone: 'info' as const,
	},
	{
		value: 'sending' as const,
		label: __( 'Going out', 'pressylo' ),
		tone: 'warning' as const,
	},
	{
		value: 'sent' as const,
		label: __( 'Sent', 'pressylo' ),
		tone: 'success' as const,
	},
	{
		value: 'stopped' as const,
		label: __( 'Stopped', 'pressylo' ),
		tone: 'danger' as const,
	},
];

export function IssueState( { status }: { status: Issue[ 'status' ] } ) {
	const state = getIssueStates().find( ( { value } ) => value === status )!;
	return <Badge tone={ state.tone }>{ state.label }</Badge>;
}
