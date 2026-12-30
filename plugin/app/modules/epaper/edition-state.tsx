import { Badge } from '@pressylo/ui';
import { __ } from '@wordpress/i18n';

export const EditionState = ( { status }: { status: string } ) => (
	<Badge tone={ status === 'published' ? 'success' : 'neutral' }>
		{ status === 'published'
			? __( 'On the website', 'pressylo' )
			: __( 'Draft', 'pressylo' ) }
	</Badge>
);
