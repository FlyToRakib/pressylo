import { __ } from '@wordpress/i18n';

/** What readers see as heading of a correction. */
export const getCorrectionKinds = () => [
	{
		value: 'correction',
		label: __( 'Correction', 'pressylo' ),
		help: __( 'Something was wrong.', 'pressylo' ),
	},
	{
		value: 'clarification',
		label: __( 'Clarification', 'pressylo' ),
		help: __( 'Something could be misunderstood.', 'pressylo' ),
	},
	{
		value: 'update',
		label: __( 'Update', 'pressylo' ),
		help: __( 'Something new has happened.', 'pressylo' ),
	},
	{
		value: 'retraction',
		label: __( 'Retraction', 'pressylo' ),
		help: __( 'The article is taken back.', 'pressylo' ),
	},
];
